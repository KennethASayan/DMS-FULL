<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use App\DMS\IncomingDocumentInitial;
use App\DMS\IncomingDocumentOard;
use App\DMS\IncomingDocumentFinalAction;
use App\DMS\IncomingDocumentRerouted;
use App\DMS\IncomingDocumentDocumentApproval;
use App\DMS\IncomingDocumentUploadingOfFinalAction;
use App\DMS\IncomingDocumentFinalActionHistory;
use App\DMS\IncomingDocumentUploadingOfFinalActionHistory;
use App\DMS\IncomingDocumentReroutedReceipt;
use App\DMS\IncomingDocumentOardReceipt;
use App\DMS\Logs;
use Barryvdh\DomPDF\Facade\Pdf;
use setasign\Fpdi\Fpdi;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;

class DmsDocumentController extends Controller
{
    private function shouldCloseDocument(array $referredOffices): bool
    {
        $closingOffices = ['MGB', 'EMB'];
        $referredOfficesUpper = array_map('strtoupper', $referredOffices);
        return count(array_intersect($referredOfficesUpper, $closingOffices)) > 0;
    }

     private function applyConfidentialFilter($query, string $userDeptUpper)
    {
        // Offices that can ALWAYS see confidential documents
        $privilegedOffices = ['ORED', 'LEGAL DIVISION'];
        $isPrivileged = in_array($userDeptUpper, $privilegedOffices);

        if ($isPrivileged) {
            return $query;
        }

        // Apply filtering logic for other users
        $query->where(function ($q) use ($userDeptUpper) {
            // Rule 1: Always show documents that are NOT confidential
            $q->where(function ($q1) {
                $q1->where(DB::raw('LOWER(document_classification)'), '!=', 'confidential')
                    ->orWhereNull('document_classification')
                    ->orWhere('document_classification', '');
            });

            $q->orWhere(function ($q2) use ($userDeptUpper) {
                $q2->where(DB::raw('LOWER(document_classification)'), 'confidential');

                $q2->where(function ($q3) use ($userDeptUpper) {

                    $q3->whereRaw('UPPER(receiving_office) = ?', [$userDeptUpper]);


                    $q3->orWhereRaw(
                        "referred_office::text ILIKE ?",
                        ['%' . $userDeptUpper . '%']
                    );

                    $q3->orWhereHas('oard', function ($qOard) use ($userDeptUpper) {
                        $qOard->whereRaw(
                            "final_action_office::text ILIKE ?",
                            ['%' . $userDeptUpper . '%']
                        );
                    });

                    $q3->orWhereHas('rerouted', function ($qReroute) use ($userDeptUpper) {
                        $qReroute->whereRaw(
                            "office_rerouted::text ILIKE ?",
                            ['%' . $userDeptUpper . '%']
                        );
                    });

                    $q3->orWhereHas('finalActionHistory', function ($qHistory) use ($userDeptUpper) {
                        $qHistory->whereRaw('UPPER(office_name) = ?', [$userDeptUpper]);
                    });

                    // Access Condition F: User has uploaded final action documents
                    $q3->orWhereHas('uploadingOfFinalActionHistory', function ($qUpload) use ($userDeptUpper) {
                        $qUpload->whereRaw('UPPER(office_name) = ?', [$userDeptUpper]);
                    });

                    // Access Condition G: User has recorded OARD receipt
                    $q3->orWhereHas('oardReceipts', function ($qReceipt) use ($userDeptUpper) {
                        $qReceipt->whereRaw('UPPER(office_name) = ?', [$userDeptUpper]);
                    });

                    // Access Condition H: User has recorded Rerouted receipt
                    $q3->orWhereHas('reroutedReceipts', function ($qReceipt) use ($userDeptUpper) {
                        $qReceipt->whereRaw('UPPER(office_name) = ?', [$userDeptUpper]);
                    });
                });
            });
        });

        return $query;
    }
    private function calculateOfficeDueDate($document): ?Carbon
    {
        // 1. Prioritize Document Deadline
        if ($document->document_deadline) {
            try {
                return Carbon::parse($document->document_deadline, 'Asia/Manila')->startOfDay();
            } catch (\Exception $e) {
                // Fall through
            }
        }

        // 2. Fallback to ARTA Deadline
        if ($document->arta_deadline && strtoupper($document->arta_deadline) !== 'NOT APPLICABLE') {
            try {
                return Carbon::parse($document->arta_deadline, 'Asia/Manila')->startOfDay();
            } catch (\Exception $e) {
                return null;
            }
        }

        return null;
    }
    private function getAssignedFinalActionOffices($document): array
    {
        $referredOffices = $document->referred_office ? json_decode($document->referred_office, true) : [];
        $hasRscigInInitialReferral = in_array('RSCIG', $referredOffices);

        $isRerouted = !empty($document->rerouted?->office_rerouted);
        $finalActionOffices = json_decode($document->oard?->final_action_office ?? '[]', true) ?? [];
        $reroutedOffices = json_decode($document->rerouted?->office_rerouted ?? '[]', true) ?? [];

        $finalList = [];

        if ($isRerouted) {
            $finalList = array_merge($reroutedOffices, $finalActionOffices);
            $finalList = array_unique(array_map(fn($o) => Str::upper(trim($o)), $finalList));

            if ($hasRscigInInitialReferral) {
                $finalListUpper = array_map('strtoupper', $finalList);
                if (!in_array('RSCIG', $finalListUpper)) {
                    $finalList[] = 'RSCIG';
                }
            }

            $referredOfficesUpper = array_map('strtoupper', $referredOffices);
            $hasArdTsInReferral = in_array('ARD TS', $referredOfficesUpper);

            $finalActionOfficesUpper = array_map('strtoupper', $finalActionOffices);
            $ARD_TS_GROUP = ['CDD', 'ED', 'LPDD', 'SMD', 'OARDTS-TASK FORCE'];
            $hasArdTsDesignated = count(array_intersect($finalActionOfficesUpper, $ARD_TS_GROUP)) > 0;

            if ($hasArdTsInReferral && !$hasArdTsDesignated) {
                $finalListUpper = array_map('strtoupper', $finalList);
                if (!in_array('ARD TS', $finalListUpper)) {
                    $finalList[] = 'ARD TS';
                }
            }

            // 🔥 ADD THIS: Check ARD MS routing status
            $hasArdMsInReferral = in_array('ARD MS', $referredOfficesUpper);
            $ARD_MS_GROUP = ['ADMIN DIVISION', 'FINANCE DIVISION', 'LEGAL DIVISION', 'PMD', 'RSCIG'];
            $hasArdMsDesignated = count(array_intersect($finalActionOfficesUpper, $ARD_MS_GROUP)) > 0;

            if ($hasArdMsInReferral && !$hasArdMsDesignated) {
                $finalListUpper = array_map('strtoupper', $finalList);
                if (!in_array('ARD MS', $finalListUpper)) {
                    $finalList[] = 'ARD MS';
                }
            }
        } elseif (!empty($finalActionOffices)) {
            $finalList = $finalActionOffices;
        } else {
            $internalOffices = ['ARD MS', 'ARD TS', 'RSCIG'];
            $referredUpper = array_map('strtoupper', $referredOffices);
            if (count(array_intersect($referredUpper, $internalOffices)) > 0) {
                $finalList = $referredOffices;
            }
        }

        return collect($finalList)
            ->map(fn($office) => Str::upper(trim($office)))
            ->filter()
            ->unique()
            ->values()
            ->toArray();
    }

    private function isUserFinalActionAssignee(string $userDept, IncomingDocumentInitial $document): bool
    {
        $userDeptUpper = Str::upper($userDept);

        // 1. Check if the user is explicitly assigned as a final action office via OARD
        $docFinalActionOfficeRaw = $document->oard->final_action_office ?? '[]';
        $docFinalActionOffice = json_decode($docFinalActionOfficeRaw, true) ?? [];
        $isOriginalFinalActionDesk = in_array($userDeptUpper, array_map(fn($o) => Str::upper(trim($o)), $docFinalActionOffice));

        // 2. Check if the user is the destination of the last reroute
        $isReroutedDesk = false;
        $reroutedOffice = $document->rerouted?->office_rerouted;
        if ($reroutedOffice) {
            $reroutedOffices = json_decode($reroutedOffice, true) ?? [];
            $isReroutedDesk = in_array($userDeptUpper, array_map(fn($o) => Str::upper(trim($o)), $reroutedOffices));
        }

        // 3. Check for RSCIG Bypass authorization
        $referredOfficesRaw = $document->referred_office ?? '[]';
        $referredOfficesUpper = array_map(fn($o) => Str::upper(trim($o)), json_decode($referredOfficesRaw, true) ?? []);
        $isRscigBypass = in_array('RSCIG', $referredOfficesUpper);
        $isRscigBypassDesk = ($userDeptUpper === 'RSCIG') && $isRscigBypass;

        // A user can submit final action if they are assigned, rerouted, or authorized via the RSCIG bypass.
        return $isOriginalFinalActionDesk || $isReroutedDesk || $isRscigBypassDesk;
    }

    /**
     * Helper to check if a user is the destination of the last reroute.
     */
    private function isUserReroutedDesk(string $userDept, IncomingDocumentInitial $document): bool
    {
        $userDeptUpper = Str::upper($userDept);
        $reroutedOffice = $document->rerouted?->office_rerouted;

        if (!$reroutedOffice) {
            return false;
        }

        $reroutedOffices = json_decode($reroutedOffice, true) ?? [];

        // FIX: Safely uppercase and trim before checking for existence
        $reroutedOfficesUpper = array_map(fn($o) => Str::upper(trim($o)), $reroutedOffices);

        return in_array($userDeptUpper, $reroutedOfficesUpper);
    }

    private function validateRscigFinalAction(Request $request, IncomingDocumentInitial $document): bool
    {
        $userDeptUpper = Str::upper(auth()->user()->user_dept);
        $userOffice = auth()->user()->user_dept;

        // 1. Check if the user is RSCIG AND the document was referred to RSCIG (the bypass condition)
        if ($userDeptUpper !== 'RSCIG') {
            return true;
        }

        $referredOfficesRaw = $document->referred_office ?? '[]';
        $referredOfficesUpper = array_map(fn($o) => Str::upper(trim($o)), json_decode($referredOfficesRaw, true) ?? []);
        $isRscigBypassActive = in_array('RSCIG', $referredOfficesUpper);

        if (!$isRscigBypassActive) {
            return true;
        }

        // Check for existing "No Compliance" lock for this office
        $isOfficePermanentlyLocked = $this->hasOfficeCompletedFinalAction($userOffice, $document);
        if ($isOfficePermanentlyLocked) {
            return true;
        }

        // --- Fields are MANDATORY once RSCIG is the assigned desk (No "intent" check needed) ---

        $rules = [
            'instructions_for_final_action' => 'required|string',
            'date_received_by_final_action_office' => 'required|date',
            'time_received_by_final_action_office' => 'required|string',
        ];

        $messages = [
            'instructions_for_final_action.required' => 'Instructions for Final Action Office are required.',
            'date_received_by_final_action_office.required' => 'Date received by Final Action Office is required.',
            'time_received_by_final_action_office.required' => 'Time received by Final Action Office is required.',
        ];

        $validator = Validator::make($request->all(), $rules, $messages);

        // Implement the EITHER/OR logic for compliance status
        $noComplianceSent = filter_var($request->input('no_compliance'), FILTER_VALIDATE_BOOLEAN);
        $documentType = $request->input('document_type');

        if (!$noComplianceSent && !$documentType) {
            // Add the custom error message to the validator explicitly
            $validator->after(function ($validator) {
                $validator->errors()->add('instructionType', 'RSCIG must select an Instruction Type or check "No Compliance Required" to finalize the action.');
            });
        }

        // If validation fails (either base rules or after hook), Laravel throws a 422
        if ($validator->fails()) {
            $validator->validate();
        }

        return true;
    }

    /**
     * Enforces validation rules for any Final Action submission (Original or Rerouted, excluding RSCIG bypass).
     */
    private function validateFinalActionSubmission(Request $request): bool
    {
        // 1. Check if the user is attempting to save any final action data.
        $isSubmittingFinalActionData = $request->hasAny([
            'instructions_for_final_action',
            'date_received_by_final_action_office',
            'time_received_by_final_action_office',
            'no_compliance',
            'document_type'
        ]) && (
            $request->filled('instructions_for_final_action') ||
            $request->filled('date_received_by_final_action_office') ||
            $request->filled('document_type') ||
            filter_var($request->input('no_compliance'), FILTER_VALIDATE_BOOLEAN)
        );

        if (!$isSubmittingFinalActionData) {
            return true; // No final action fields submitted, no validation needed.
        }

        $rules = [
            'instructions_for_final_action' => 'required|string',
            'date_received_by_final_action_office' => 'required|date',
            'time_received_by_final_action_office' => 'required|string',
        ];

        $messages = [
            'instructions_for_final_action.required' => 'Instructions for Final Action Office are required.',
            'date_received_by_final_action_office.required' => 'Date received by Final Action Office is required.',
            'time_received_by_final_action_office.required' => 'Time received by Final Action Office is required.',
        ];

        $validator = Validator::make($request->all(), $rules, $messages);

        // Implement the EITHER/OR logic for compliance status
        $noComplianceSent = filter_var($request->input('no_compliance'), FILTER_VALIDATE_BOOLEAN);
        $documentType = $request->input('document_type');

        if (!$noComplianceSent && !$documentType) {
            // Add the custom error message to the validator explicitly
            $validator->after(function ($validator) {
                $validator->errors()->add('instructionType', 'You must select an Instruction Type or check "No Compliance Required" to finalize the action.');
            });
        }

        // If validation fails, Laravel throws a 422
        if ($validator->fails()) {
            $validator->validate();
        }

        return true;
    }



public function getGeneralDueDocuments(Request $request)
{
    try {
        $today = Carbon::today('Asia/Manila')->toDateString();
        $tomorrow = Carbon::tomorrow('Asia/Manila')->toDateString();

        $query = IncomingDocumentInitial::query()
            ->select('tbl_incoming_documents_initial.*')
            ->where('status', '!=', 'CLOSED_MGB_EMB')
            ->with([
                'oard:fk_incoming_initial_id,final_action_office',
                'rerouted:fk_incoming_initial_id,office_rerouted',
                'finalActionHistory',
                'uploadingOfFinalActionHistory'
            ]);

        // 🔥 CRITICAL FIX: Filter to show ONLY General Circulation documents (exclude Confidential)
        $query->where(function ($q) {
            $q->where(DB::raw('LOWER(document_classification)'), '!=', 'confidential')
              ->orWhereNull('document_classification')
              ->orWhere('document_classification', '');
        });

        $query->where(function ($q) use ($today, $tomorrow) {
            $q->whereIn('document_deadline', [$today, $tomorrow])
                ->orWhere(function ($q2) use ($today, $tomorrow) {
                    $q2->whereRaw("UPPER(arta_deadline) != 'NOT APPLICABLE'")
                        ->whereIn('arta_deadline', [$today, $tomorrow]);
                });
        });

        $documents = $query->get();

        $dueDocuments = [
            'due_today' => [],
            'due_tomorrow' => [],
            'total' => 0,
        ];

        foreach ($documents as $document) {
            $officeDueDate = $this->calculateOfficeDueDate($document);
            if (!$officeDueDate) continue;

            $assignedFinalOfficesUpper = $this->getAssignedFinalActionOffices($document);

            $completedOffices = [];
            $finalActionHistory = $document->finalActionHistory->whereNotNull('office_name');
            $uploadHistory = $document->uploadingOfFinalActionHistory->whereNotNull('office_name');

            $hasFinalActionOfficesAssigned = !empty($document->oard?->final_action_office);
            $isReferredToArdMs = Str::contains($document->referred_office, ['ARD MS']);
            $isReferredToArdTs = Str::contains($document->referred_office, ['ARD TS']);
            $isStillInArdRoutingPhase = ($isReferredToArdMs || $isReferredToArdTs) && !$hasFinalActionOfficesAssigned;

            $ARD_MS_GROUP = ['ADMIN DIVISION', 'FINANCE DIVISION', 'LEGAL DIVISION', 'PMD', 'RSCIG'];
            $ARD_TS_GROUP = ['CDD', 'ED', 'LPDD', 'SMD', 'OARDTS-TASK FORCE'];
            $finalOfficesUpper = array_map('strtoupper', json_decode($document->oard->final_action_office ?? '[]', true) ?? []);

            $hasArdMsDesignated = count(array_intersect($finalOfficesUpper, $ARD_MS_GROUP)) > 0;
            $hasArdTsDesignated = count(array_intersect($finalOfficesUpper, $ARD_TS_GROUP)) > 0;

            $reroutedOfficesRaw = $document->rerouted?->office_rerouted ?? '[]';
            $reroutedOffices = json_decode($reroutedOfficesRaw, true) ?? [];
            $reroutedOfficesUpper = array_map(fn($o) => Str::upper(trim($o)), $reroutedOffices);
            $hasActiveReroute = !empty($reroutedOffices);

            $hasOfficeRerouted = function ($officeName) use ($document, $hasActiveReroute, $reroutedOfficesUpper) {
                if (!$hasActiveReroute) {
                    return false;
                }

                $officeUpper = Str::upper(trim($officeName));

                if ($officeUpper === 'RSCIG') {
                    $rscigHistory = $document->finalActionHistory->first(function ($h) {
                        return Str::upper(trim($h->office_name)) === 'RSCIG';
                    });

                    if (!$rscigHistory) {
                        return false;
                    }

                    $hasNoCompliance = $rscigHistory->no_compliance === true;
                    $hasReroutedAway = !in_array('RSCIG', $reroutedOfficesUpper);

                    return $hasNoCompliance || $hasReroutedAway;
                }

                $officeHistory = $document->finalActionHistory->first(function ($h) use ($officeUpper) {
                    return Str::upper(trim($h->office_name)) === $officeUpper;
                });

                if (!$officeHistory) {
                    return false;
                }

                $hasSubmittedAction = $officeHistory->instructions_for_final_action ||
                    $officeHistory->document_type ||
                    $officeHistory->no_compliance;

                return $hasSubmittedAction && !in_array($officeUpper, $reroutedOfficesUpper);
            };

            // 🔥 CRITICAL FIX: Check completion for each assigned office
            foreach ($assignedFinalOfficesUpper as $office) {
                $isArdRouter = in_array($office, ['ARD MS', 'ARD TS']);

                if ($isArdRouter && $isStillInArdRoutingPhase) {
                    continue;
                }

                $history = $finalActionHistory->filter(function ($h) use ($office) {
                    return Str::upper(trim($h->office_name)) === $office;
                })->sortByDesc('updated_at')->first();

                // 🔥 CRITICAL FIX: Get LATEST upload record and validate properly
                $uploadRecord = $uploadHistory->filter(function ($u) use ($office) {
                    return Str::upper(trim($u->office_name)) === $office;
                })->sortByDesc('updated_at')->first();

                $isNoCompliance = $history && filter_var($history->no_compliance, FILTER_VALIDATE_BOOLEAN);

                // ✅ FIXED: Comprehensive upload completion validation
                $isUploadComplete = false;

                if ($uploadRecord) {
                    $hasDocument = !empty($uploadRecord->final_action_document) &&
                                   $uploadRecord->final_action_document !== null;

                    $hasDate = !empty($uploadRecord->date_released) &&
                               $uploadRecord->date_released !== null;

                    $hasMode = !empty($uploadRecord->mode_of_release) &&
                               $uploadRecord->mode_of_release !== null;

                    if ($hasDocument && $hasDate && $hasMode) {
                        $modeOfRelease = is_string($uploadRecord->mode_of_release)
                            ? json_decode($uploadRecord->mode_of_release, true)
                            : $uploadRecord->mode_of_release;

                        if (is_array($modeOfRelease) && !empty($modeOfRelease)) {
                            $isUploadComplete = true;
                        } elseif (!is_array($modeOfRelease) && !empty($modeOfRelease)) {
                            $isUploadComplete = true;
                        }
                    }
                }

                $isArdRoutingAssignmentComplete = false;
                if ($office === 'ARD MS' && $hasArdMsDesignated) {
                    $isArdRoutingAssignmentComplete = true;
                }
                if ($office === 'ARD TS' && $hasArdTsDesignated) {
                    $isArdRoutingAssignmentComplete = true;
                }

                $hasThisOfficeRerouted = $hasOfficeRerouted($office);

                // ✅ Office is complete if ANY of these conditions are met
                $isCompliant = $isNoCompliance ||
                    $isUploadComplete ||
                    $isArdRoutingAssignmentComplete ||
                    $hasThisOfficeRerouted;

                if ($isCompliant) {
                    $completedOffices[] = $office;
                }
            }

            $pendingOffices = array_diff($assignedFinalOfficesUpper, $completedOffices);
            $finalPendingOffices = [];

            $referredOfficesList = json_decode($document->referred_office ?? '[]', true) ?? [];
            $referredOfficesUpper = array_map('strtoupper', $referredOfficesList);
            $hasRscigInReferral = in_array('RSCIG', $referredOfficesUpper);

            $rscigHistory = $document->finalActionHistory->first(function ($h) {
                return Str::upper(trim($h->office_name)) === 'RSCIG';
            });
            $hasRscigSubmittedNoCompliance = $rscigHistory && filter_var($rscigHistory->no_compliance, FILTER_VALIDATE_BOOLEAN);
            $hasRscigRerouted = $hasOfficeRerouted('RSCIG');
            $isRscigStillPending = $hasRscigInReferral && !$hasRscigRerouted && !$hasRscigSubmittedNoCompliance;

            $hasArdTsInReferral = in_array('ARD TS', $referredOfficesUpper);
            $isArdTsWaiting = $hasArdTsInReferral && !$hasArdTsDesignated;

            $hasArdMsInReferral = in_array('ARD MS', $referredOfficesUpper);
            $isArdMsWaiting = $hasArdMsInReferral && !$hasArdMsDesignated;

            if ($isStillInArdRoutingPhase && empty($document->oard?->final_action_office)) {
                $finalPendingOffices = array_filter($referredOfficesList, function ($o) use ($isRscigStillPending) {
                    $officeUpper = Str::upper(trim($o));
                    if ($officeUpper === 'RSCIG') {
                        return $isRscigStillPending;
                    }
                    return in_array($officeUpper, ['ARD MS', 'ARD TS']);
                });
            } else {
                foreach ($pendingOffices as $pendingOffice) {
                    if ($pendingOffice === 'RSCIG' && !$isRscigStillPending) {
                        continue;
                    }
                    if ($pendingOffice === 'ARD MS' && !$isArdMsWaiting) {
                        continue;
                    }
                    if ($pendingOffice === 'ARD TS' && !$isArdTsWaiting) {
                        continue;
                    }

                    $finalPendingOffices[] = $pendingOffice;
                }

                // 🔥 CRITICAL FIX: Add rerouted offices with completion check
                if ($hasActiveReroute) {
                    foreach ($reroutedOfficesUpper as $reroutedOffice) {
                        // Check if this rerouted office has completed their action
                        $reroutedHistory = $finalActionHistory->filter(function ($h) use ($reroutedOffice) {
                            return Str::upper(trim($h->office_name)) === $reroutedOffice;
                        })->sortByDesc('updated_at')->first();

                        $reroutedUploadRecord = $uploadHistory->filter(function ($u) use ($reroutedOffice) {
                            return Str::upper(trim($u->office_name)) === $reroutedOffice;
                        })->sortByDesc('updated_at')->first();

                        $reroutedHasNoCompliance = $reroutedHistory && filter_var($reroutedHistory->no_compliance, FILTER_VALIDATE_BOOLEAN);

                        $reroutedIsUploadComplete = false;
                        if ($reroutedUploadRecord) {
                            $hasDocument = !empty($reroutedUploadRecord->final_action_document);
                            $hasDate = !empty($reroutedUploadRecord->date_released);
                            $hasMode = !empty($reroutedUploadRecord->mode_of_release);

                            if ($hasDocument && $hasDate && $hasMode) {
                                $modeOfRelease = is_string($reroutedUploadRecord->mode_of_release)
                                    ? json_decode($reroutedUploadRecord->mode_of_release, true)
                                    : $reroutedUploadRecord->mode_of_release;

                                if (is_array($modeOfRelease) && !empty($modeOfRelease)) {
                                    $reroutedIsUploadComplete = true;
                                } elseif (!is_array($modeOfRelease) && !empty($modeOfRelease)) {
                                    $reroutedIsUploadComplete = true;
                                }
                            }
                        }

                        // Only add rerouted office if they haven't completed their action
                        $reroutedIsComplete = $reroutedHasNoCompliance || $reroutedIsUploadComplete;

                        if (!$reroutedIsComplete && !in_array($reroutedOffice, $finalPendingOffices)) {
                            $finalPendingOffices[] = $reroutedOffice;
                        }
                    }
                }

                if ($isRscigStillPending && !in_array('RSCIG', $finalPendingOffices)) {
                    $finalPendingOffices[] = 'RSCIG';
                }
                if ($isArdTsWaiting && !in_array('ARD TS', $finalPendingOffices)) {
                    $finalPendingOffices[] = 'ARD TS';
                }
                if ($isArdMsWaiting && !in_array('ARD MS', $finalPendingOffices)) {
                    $finalPendingOffices[] = 'ARD MS';
                }
            }

            $finalPendingOffices = collect($finalPendingOffices)
                ->unique()
                ->map(fn($o) => Str::upper(trim($o)))
                ->filter()
                ->values()
                ->toArray();

            if (!empty($finalPendingOffices)) {
                $docData = [
                    'id' => $document->incoming_initial_id,
                    'documentNo' => $document->document_no,
                    'subject' => $document->subject,
                    'dueDate' => $document->document_deadline ?? null,
                    'artaDeadline' => $document->arta_deadline ?? null,
                    'pendingFinalActionOffices' => $finalPendingOffices,
                ];

                if ($officeDueDate->isToday('Asia/Manila')) {
                    $dueDocuments['due_today'][] = $docData;
                } elseif ($officeDueDate->isTomorrow('Asia/Manila')) {
                    $dueDocuments['due_tomorrow'][] = $docData;
                }
            }
        }

        $dueDocuments['total'] = count($dueDocuments['due_today']) + count($dueDocuments['due_tomorrow']);

        return response()->json($dueDocuments);
    } catch (\Exception $e) {
        Log::error('Error fetching general due documents: ' . $e->getMessage(), [
            'trace' => $e->getTraceAsString()
        ]);
        return response()->json([
            'message' => 'Error fetching general due documents',
            'error' => $e->getMessage()
        ], 500);
    }
}
    public function getDocumentTimeline($id)
    {
        try {
            // 1. Fetch the main document and its related records
            $document = IncomingDocumentInitial::with([
                'oard',
                'rerouted',
                'finalActionHistory',
                'oardReceipts',
                'reroutedReceipts',
                'documentApproval',
                'uploadingOfFinalActionHistory',
                'uploadingOfFinalAction',
            ])->findOrFail($id);

            $timeline = [];


            // 1. Initial Document Creation/Received (Base Record)
            $timeline[] = [
                'timestamp' => $document->created_at,
                'office' => $document->receiving_office,
                'processedBy' => $document->received_by_name ?? 'RECORDS UNIT',
                'description' => 'Document received and logged into the system.',
                'status' => 'complete',
                'compliance' => null,
                'referral' => 'Initial Entry',
            ];

            // 2. ORED Referral/HEAD Action
            if (!empty($document->referred_office)) {
                $referredOffices = json_decode($document->referred_office, true);

                $releaseDate = $document->date_released_to_bureaus;
                $releaseTime = $document->time_released_to_bureaus;

                $timestamp = $document->created_at; // Fallback

                // Fix for Invalid Date: Only attempt to parse if the date field is present
                if ($releaseDate) {
                    $timestamp = Carbon::parse($releaseDate . ' ' . ($releaseTime ?? '00:00:00'));
                }

                $timeline[] = [
                    'timestamp' => $timestamp,
                    'office' => 'ORED',
                    'processedBy' => 'ORED/HEA',
                    'description' => 'Document referred to: ' . implode(', ', $referredOffices) . '.',
                    'status' => 'complete',
                    'compliance' => null,
                    'referral' => 'Internal Referral',
                ];
            }

            // 3. ARD/OARD Assignment Action (OARD record creation)
            if ($document->oard) {
                $oardData = $document->oard;
                $finalActionOffices = json_decode($oardData->final_action_office ?? '[]', true);
                $finalOfficesString = implode(', ', $finalActionOffices);

                $oardTimestamp = $oardData->created_at;

                if (!empty($finalActionOffices)) {
                    $timeline[] = [
                        'timestamp' => $oardTimestamp,
                        'office' => 'ARD MS/TS',
                        'processedBy' => 'ARD Officer',
                        'description' => 'Final Action Desk(s) assigned: ' . $finalOfficesString . '.',
                        'status' => 'complete',
                        'compliance' => null,
                        'referral' => 'OARD Assignment',
                    ];
                }
            }


            // 4. Final Action History (Compliance/No Compliance Required)
            foreach ($document->finalActionHistory as $history) {
                $status = 'complete';
                $compliance = 'Compliant';
                $description = $history->instructions_for_final_action ?? 'Action/Instruction Submitted.';

                if ($history->no_compliance) {
                    // FIX: Setting the compliance string to include "Required"
                    $compliance = 'No Compliance Required';
                    $description = 'Office submitted "No Compliance" for the instruction.';
                }

                $receivedDate = $history->date_received_by_final_action_office;
                $receivedTime = $history->time_received_by_final_action_office;
                $timestamp = $receivedDate ? Carbon::parse($receivedDate . ' ' . ($receivedTime ?? '00:00:00')) : $history->updated_at;

                $timeline[] = [
                    'timestamp' => $timestamp,
                    'office' => $history->office_name,
                    'processedBy' => $history->office_name, // Placeholder for actual user name if available
                    'description' => $description,
                    'status' => $status,
                    'compliance' => $compliance,
                    'referral' => 'Final Action',
                ];
            }

            // 5. Reroutes (from IncomingDocumentRerouted)
            if ($document->rerouted && !empty($document->rerouted->office_rerouted)) {
                $reroutedOffices = json_decode($document->rerouted->office_rerouted, true) ?? [];
                $rerouteTimestamp = $document->rerouted->date_rerouted . ' ' . $document->rerouted->time_rerouted;

                // Add the main reroute entry
                $timeline[] = [
                    'timestamp' => Carbon::parse($rerouteTimestamp),
                    'office' => 'ARD/OARD',
                    'processedBy' => 'OARD/REROUTING OFFICER',
                    'description' => 'Document re-routed to: ' . implode(', ', $reroutedOffices) . '.',
                    'status' => 'complete',
                    'compliance' => null,
                    'referral' => 'Rerouting',
                ];

                // Add individual reroute receipts
                foreach ($document->reroutedReceipts as $receipt) {
                    $timeline[] = [
                        'timestamp' => Carbon::parse($receipt->date_received . ' ' . $receipt->time_received),
                        'office' => $receipt->office_name,
                        'processedBy' => $receipt->office_name,
                        'description' => 'Document receipt acknowledged after re-route.',
                        'status' => 'complete',
                        'compliance' => null,
                        'referral' => 'Reroute Receipt',
                    ];
                }
            }

            // 6. Final Action Upload (from IncomingDocumentUploadingOfFinalActionHistory)
            foreach ($document->uploadingOfFinalActionHistory as $uploadHistory) {
                $timeline[] = [
                    'timestamp' => $uploadHistory->date_released,
                    'office' => $uploadHistory->office_name,
                    'processedBy' => $uploadHistory->office_name,
                    'description' => 'Final action document released to sender via ' . ($uploadHistory->mode_of_release ?? 'Unknown') . '.',
                    'status' => 'complete',
                    'referral' => 'Final Release',
                ];
            }

            $sortedTimeline = collect($timeline)
                ->filter(fn($item) => $item['timestamp'] !== null)
                ->sortBy('timestamp')
                ->values()
                ->all();

            // Convert Carbon instances to string for JSON
            $formattedTimeline = array_map(function ($item) {
                if ($item['timestamp'] instanceof Carbon) {
                    $item['timestamp'] = $item['timestamp']->toDateTimeString();
                }
                return $item;
            }, $sortedTimeline);


            return response()->json($formattedTimeline);
        } catch (\Exception $e) {
            Log::error('Error fetching document timeline: ' . $e->getMessage(), ['id' => $id]);
            return response()->json([
                'message' => 'Error fetching document timeline',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    private function hasOfficeCompletedFinalAction(string $userDept, IncomingDocumentInitial $document): bool
    {
        $userDeptUpper = Str::upper($userDept);

        // Find the latest history entry for the current user's office.
        $latestHistory = $document->finalActionHistory()
            ->where(DB::raw('UPPER(office_name)'), $userDeptUpper)
            ->latest() // Use the latest one saved
            ->first();

        if (!$latestHistory) {
            return false;
        }

        // An office is considered permanently locked if they selected "No Compliance" or submitted action.
        return filter_var($latestHistory->no_compliance, FILTER_VALIDATE_BOOLEAN) ||
            ($latestHistory->instructions_for_final_action && $latestHistory->date_received_by_final_action_office);
    }

    private function haveAllFinalActionOfficesCompleted(IncomingDocumentInitial $document): bool
    {
        // 1. Get assigned offices
        $finalOfficesRaw = $document->oard->final_action_office ?? '[]';
        $assignedOfficesUpper = array_map(fn($o) => Str::upper(trim($o)), json_decode($finalOfficesRaw, true) ?? []);

        if (empty($assignedOfficesUpper)) {
            return false;
        }

        // 2. Get offices that completed uploads (This is the true measure of completion for instruction types)
        $completedUploads = IncomingDocumentUploadingOfFinalActionHistory::where('fk_incoming_initial_id', $document->incoming_initial_id)
            ->whereNotNull('final_action_document')
            ->pluck('office_name')
            ->map(fn($name) => Str::upper(trim($name)))
            ->unique()
            ->toArray();

        $officesReadyForClosure = [];

        foreach ($assignedOfficesUpper as $office) {
            $history = $document->finalActionHistory()
                ->where(DB::raw('UPPER(office_name)'), $office)
                ->latest()
                ->first();

            $isNoCompliance = $history && filter_var($history->no_compliance, FILTER_VALIDATE_BOOLEAN);
            $isUploadComplete = in_array($office, $completedUploads);

            if ($isNoCompliance || $isUploadComplete) {
                // An office is complete if they explicitly waived compliance OR completed the final upload step.
                $officesReadyForClosure[] = $office;
            }
        }

        // If the count of offices ready for closure matches the original assigned list, the document is globally complete.
        return count($officesReadyForClosure) === count($assignedOfficesUpper);
    }

 // DmsDocumentController.php

public function getDueDocuments(Request $request)
{
    try {
        $userDept = Str::upper(auth()->user()->user_dept);
        $today = Carbon::today('Asia/Manila')->toDateString();
        $tomorrow = Carbon::tomorrow('Asia/Manila')->toDateString();

        $query = IncomingDocumentInitial::query()
            ->select('tbl_incoming_documents_initial.*')
            ->where('status', '!=', 'CLOSED_MGB_EMB')
            ->with([
                'oard:fk_incoming_initial_id,final_action_office',
                'rerouted:fk_incoming_initial_id,office_rerouted',
                'finalActionHistory',
                'uploadingOfFinalActionHistory'
            ]);

        $query = $this->applyConfidentialFilter($query, $userDept);

        $query->where(function ($q) use ($today, $tomorrow) {
            $q->whereIn('document_deadline', [$today, $tomorrow])
                ->orWhere(function ($q2) use ($today, $tomorrow) {
                    $q2->whereRaw("UPPER(arta_deadline) != 'NOT APPLICABLE'")
                        ->whereIn('arta_deadline', [$today, $tomorrow]);
                });
        });

        $documents = $query->get();

        $dueDocuments = [
            'due_today' => [],
            'due_tomorrow' => [],
            'total' => 0,
        ];

        foreach ($documents as $document) {
            $officeDueDate = $this->calculateOfficeDueDate($document);
            if (!$officeDueDate) continue;

            $assignedFinalOfficesUpper = $this->getAssignedFinalActionOffices($document);

            $completedOffices = [];
            $finalActionHistory = $document->finalActionHistory->whereNotNull('office_name');
            $uploadHistory = $document->uploadingOfFinalActionHistory->whereNotNull('office_name');

            $hasFinalActionOfficesAssigned = !empty($document->oard?->final_action_office);
            $isReferredToArdMs = Str::contains($document->referred_office, ['ARD MS']);
            $isReferredToArdTs = Str::contains($document->referred_office, ['ARD TS']);
            $isStillInArdRoutingPhase = ($isReferredToArdMs || $isReferredToArdTs) && !$hasFinalActionOfficesAssigned;

            $ARD_MS_GROUP = ['ADMIN DIVISION', 'FINANCE DIVISION', 'LEGAL DIVISION', 'PMD', 'RSCIG'];
            $ARD_TS_GROUP = ['CDD', 'ED', 'LPDD', 'SMD', 'OARDTS-TASK FORCE'];
            $finalOfficesUpper = array_map('strtoupper', json_decode($document->oard->final_action_office ?? '[]', true) ?? []);

            $hasArdMsDesignated = count(array_intersect($finalOfficesUpper, $ARD_MS_GROUP)) > 0;
            $hasArdTsDesignated = count(array_intersect($finalOfficesUpper, $ARD_TS_GROUP)) > 0;

            // 🎯 Get reroute information
            $reroutedOfficesRaw = $document->rerouted?->office_rerouted ?? '[]';
            $reroutedOffices = json_decode($reroutedOfficesRaw, true) ?? [];
            $reroutedOfficesUpper = array_map(fn($o) => Str::upper(trim($o)), $reroutedOffices);
            $hasActiveReroute = !empty($reroutedOffices);

            // 🔥 FIXED: Corrected reroute detection logic
            $hasOfficeRerouted = function ($officeName) use ($document, $hasActiveReroute, $reroutedOfficesUpper) {
                if (!$hasActiveReroute) {
                    return false;
                }

                $officeUpper = Str::upper(trim($officeName));

                // Special handling for RSCIG
                if ($officeUpper === 'RSCIG') {
                    $rscigHistory = $document->finalActionHistory->first(function ($h) {
                        return Str::upper(trim($h->office_name)) === 'RSCIG';
                    });

                    if (!$rscigHistory) {
                        return false;
                    }

                    $hasNoCompliance = $rscigHistory->no_compliance === true;
                    $hasReroutedAway = !in_array('RSCIG', $reroutedOfficesUpper);

                    return $hasNoCompliance || $hasReroutedAway;
                }

                // ✅ FIX: For other offices
                $officeHistory = $document->finalActionHistory->first(function ($h) use ($officeUpper) {
                    return Str::upper(trim($h->office_name)) === $officeUpper;
                });

                if (!$officeHistory) {
                    return false;
                }

                $hasSubmittedAction = $officeHistory->instructions_for_final_action ||
                    $officeHistory->document_type ||
                    $officeHistory->no_compliance;

                return $hasSubmittedAction && !in_array($officeUpper, $reroutedOfficesUpper);
            };

            // 🔥 CRITICAL FIX: Check completion for each assigned office
            foreach ($assignedFinalOfficesUpper as $office) {
                $isArdRouter = in_array($office, ['ARD MS', 'ARD TS']);

                if ($isArdRouter && $isStillInArdRoutingPhase) {
                    continue;
                }

                // Get the latest history record for this office
                $history = $finalActionHistory->filter(function ($h) use ($office) {
                    return Str::upper(trim($h->office_name)) === $office;
                })->sortByDesc('updated_at')->first();

                // 🔥 CRITICAL FIX: Get LATEST upload record and validate properly
                $uploadRecord = $uploadHistory->filter(function ($u) use ($office) {
                    return Str::upper(trim($u->office_name)) === $office;
                })->sortByDesc('updated_at')->first();

                $isNoCompliance = $history && filter_var($history->no_compliance, FILTER_VALIDATE_BOOLEAN);

                // ✅ FIXED: Comprehensive upload completion validation
                $isUploadComplete = false;

                if ($uploadRecord) {
                    $hasDocument = !empty($uploadRecord->final_action_document) &&
                                   $uploadRecord->final_action_document !== null;

                    $hasDate = !empty($uploadRecord->date_released) &&
                               $uploadRecord->date_released !== null;

                    $hasMode = !empty($uploadRecord->mode_of_release) &&
                               $uploadRecord->mode_of_release !== null;

                    if ($hasDocument && $hasDate && $hasMode) {
                        $modeOfRelease = is_string($uploadRecord->mode_of_release)
                            ? json_decode($uploadRecord->mode_of_release, true)
                            : $uploadRecord->mode_of_release;

                        if (is_array($modeOfRelease) && !empty($modeOfRelease)) {
                            $isUploadComplete = true;
                        } elseif (!is_array($modeOfRelease) && !empty($modeOfRelease)) {
                            $isUploadComplete = true;
                        }
                    }
                }

                $isArdRoutingAssignmentComplete = false;
                if ($office === 'ARD MS' && $hasArdMsDesignated) {
                    $isArdRoutingAssignmentComplete = true;
                }
                if ($office === 'ARD TS' && $hasArdTsDesignated) {
                    $isArdRoutingAssignmentComplete = true;
                }

                // 🎯 Check if this office rerouted the document
                $hasThisOfficeRerouted = $hasOfficeRerouted($office);

                // ✅ Office is complete if ANY of these conditions are met
                $isCompliant = $isNoCompliance ||
                    $isUploadComplete ||
                    $isArdRoutingAssignmentComplete ||
                    $hasThisOfficeRerouted;

                if ($isCompliant) {
                    $completedOffices[] = $office;
                }
            }

            // Calculate pending offices
            $pendingOffices = array_diff($assignedFinalOfficesUpper, $completedOffices);
            $finalPendingOffices = [];

            $referredOfficesList = json_decode($document->referred_office ?? '[]', true) ?? [];
            $referredOfficesUpper = array_map('strtoupper', $referredOfficesList);
            $hasRscigInReferral = in_array('RSCIG', $referredOfficesUpper);

            $rscigHistory = $document->finalActionHistory->first(function ($h) {
                return Str::upper(trim($h->office_name)) === 'RSCIG';
            });
            $hasRscigSubmittedNoCompliance = $rscigHistory && filter_var($rscigHistory->no_compliance, FILTER_VALIDATE_BOOLEAN);
            $hasRscigRerouted = $hasOfficeRerouted('RSCIG');
            $isRscigStillPending = $hasRscigInReferral && !$hasRscigRerouted && !$hasRscigSubmittedNoCompliance;

            $hasArdTsInReferral = in_array('ARD TS', $referredOfficesUpper);
            $isArdTsWaiting = $hasArdTsInReferral && !$hasArdTsDesignated;

            $hasArdMsInReferral = in_array('ARD MS', $referredOfficesUpper);
            $isArdMsWaiting = $hasArdMsInReferral && !$hasArdMsDesignated;

            if ($isStillInArdRoutingPhase && empty($document->oard?->final_action_office)) {
                $finalPendingOffices = array_filter($referredOfficesList, function ($o) use ($isRscigStillPending) {
                    $officeUpper = Str::upper(trim($o));
                    if ($officeUpper === 'RSCIG') {
                        return $isRscigStillPending;
                    }
                    return in_array($officeUpper, ['ARD MS', 'ARD TS']);
                });
            } else {
                foreach ($pendingOffices as $pendingOffice) {
                    if ($pendingOffice === 'RSCIG' && !$isRscigStillPending) {
                        continue;
                    }
                    if ($pendingOffice === 'ARD MS' && !$isArdMsWaiting) {
                        continue;
                    }
                    if ($pendingOffice === 'ARD TS' && !$isArdTsWaiting) {
                        continue;
                    }

                    $finalPendingOffices[] = $pendingOffice;
                }

                // 🎯 Add rerouted offices to pending list
                if ($hasActiveReroute) {
                    foreach ($reroutedOfficesUpper as $reroutedOffice) {
                        // Check if this rerouted office has completed their action
                        $reroutedHistory = $finalActionHistory->filter(function ($h) use ($reroutedOffice) {
                            return Str::upper(trim($h->office_name)) === $reroutedOffice;
                        })->sortByDesc('updated_at')->first();

                        $reroutedUploadRecord = $uploadHistory->filter(function ($u) use ($reroutedOffice) {
                            return Str::upper(trim($u->office_name)) === $reroutedOffice;
                        })->sortByDesc('updated_at')->first();

                        $reroutedHasNoCompliance = $reroutedHistory && filter_var($reroutedHistory->no_compliance, FILTER_VALIDATE_BOOLEAN);

                        $reroutedIsUploadComplete = false;
                        if ($reroutedUploadRecord) {
                            $hasDocument = !empty($reroutedUploadRecord->final_action_document);
                            $hasDate = !empty($reroutedUploadRecord->date_released);
                            $hasMode = !empty($reroutedUploadRecord->mode_of_release);

                            if ($hasDocument && $hasDate && $hasMode) {
                                $modeOfRelease = is_string($reroutedUploadRecord->mode_of_release)
                                    ? json_decode($reroutedUploadRecord->mode_of_release, true)
                                    : $reroutedUploadRecord->mode_of_release;

                                if (is_array($modeOfRelease) && !empty($modeOfRelease)) {
                                    $reroutedIsUploadComplete = true;
                                } elseif (!is_array($modeOfRelease) && !empty($modeOfRelease)) {
                                    $reroutedIsUploadComplete = true;
                                }
                            }
                        }

                        // Only add rerouted office if they haven't completed their action
                        $reroutedIsComplete = $reroutedHasNoCompliance || $reroutedIsUploadComplete;

                        if (!$reroutedIsComplete && !in_array($reroutedOffice, $finalPendingOffices)) {
                            $finalPendingOffices[] = $reroutedOffice;
                        }
                    }
                }

                if ($isRscigStillPending && !in_array('RSCIG', $finalPendingOffices)) {
                    $finalPendingOffices[] = 'RSCIG';
                }
                if ($isArdTsWaiting && !in_array('ARD TS', $finalPendingOffices)) {
                    $finalPendingOffices[] = 'ARD TS';
                }
                if ($isArdMsWaiting && !in_array('ARD MS', $finalPendingOffices)) {
                    $finalPendingOffices[] = 'ARD MS';
                }
            }

            $finalPendingOffices = collect($finalPendingOffices)
                ->unique()
                ->map(fn($o) => Str::upper(trim($o)))
                ->filter()
                ->values()
                ->toArray();

            if (!empty($finalPendingOffices)) {
                $docData = [
                    'id' => $document->incoming_initial_id,
                    'documentNo' => $document->document_no,
                    'subject' => $document->subject,
                    'dueDate' => $document->document_deadline,
                    'artaDeadline' => $document->arta_deadline,
                    'pendingFinalActionOffices' => $finalPendingOffices,
                ];

                if ($officeDueDate->isToday('Asia/Manila')) {
                    $dueDocuments['due_today'][] = $docData;
                } elseif ($officeDueDate->isTomorrow('Asia/Manila')) {
                    $dueDocuments['due_tomorrow'][] = $docData;
                }
            }
        }

        $dueDocuments['total'] = count($dueDocuments['due_today']) + count($dueDocuments['due_tomorrow']);

        return response()->json($dueDocuments);
    } catch (\Exception $e) {
        Log::error('Error fetching due documents: ' . $e->getMessage(), [
            'user_dept' => auth()->user()->user_dept ?? 'N/A',
            'trace' => $e->getTraceAsString()
        ]);
        return response()->json([
            'message' => 'Error fetching due documents',
            'error' => $e->getMessage()
        ], 500);
    }
}

    public function index(Request $request)
    {
        try {
            $userDept = Str::upper(auth()->user()->user_dept);

            $query = IncomingDocumentInitial::query()
                ->select('tbl_incoming_documents_initial.*')
                ->leftJoin('users', function ($join) {
                    $join->on('tbl_incoming_documents_initial.receiving_office', '=', 'users.user_dept');
                })
                ->addSelect('users.name as received_by_name')
                ->with([
                    'oard',
                    'finalAction',
                    'oardReceipts',
                    'rerouted',
                    'documentApproval',
                    'uploadingOfFinalAction',
                    'uploadingOfFinalActionHistory',
                    'finalActionHistory',
                    'reroutedReceipts',
                ]);

            $query = $this->applyConfidentialFilter($query, $userDept);

            // Apply search filter
            if ($request->has('search') && $request->get('search') !== '') {
                $search = $request->get('search');
                $query->where(function ($q) use ($search) {
                    $q->where('document_no', 'ILIKE', "%{$search}%")
                        ->orWhere('subject', 'ILIKE', "%{$search}%")
                        ->orWhere('name_of_sender_and_address_or_office', 'ILIKE', "%{$search}%");
                });
            }

            // Apply sorting
            $sortBy = $request->get('sort_by', 'created_at');
            $sortOrder = $request->get('sort_order', 'DESC');

            // Prevent SQL injection by validating sort column
            $allowedSortColumns = ['created_at', 'updated_at', 'document_no', 'subject', 'date_received'];
            if (!in_array($sortBy, $allowedSortColumns)) {
                $sortBy = 'created_at';
            }

            $query->orderBy($sortBy, $sortOrder);

            // Apply pagination
            $perPage = $request->get('per_page', 10);
            $documents = $query->paginate($perPage);

            /** @var \Illuminate\Pagination\LengthAwarePaginator $documents */
            $documents->getCollection()->transform(function ($doc) {
                $doc->current_office = null;

                if (!empty($doc->rerouted) && !empty($doc->rerouted->office_rerouted)) {
                    $doc->current_office = $doc->rerouted->office_rerouted;
                } elseif (!empty($doc->oard) && !empty($doc->oard->final_action_office)) {
                    $doc->current_office = $doc->oard->final_action_office;
                } elseif (!empty($doc->referred_office)) {
                    $doc->current_office = $doc->referred_office;
                }

                return $doc;
            });

            return response()->json($documents);
        } catch (\Exception $e) {
            Log::error('Error fetching documents: ' . $e->getMessage(), [
                'user_dept' => auth()->user()->user_dept ?? 'N/A',
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'message' => 'Error fetching documents',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getActedDocuments(Request $request)
    {
        try {
            $userDept = Str::upper(auth()->user()->user_dept);

            $sortBy = $request->get('sort_by', 'updated_at');
            $sortOrder = $request->get('sort_order', 'DESC');
            $perPage = $request->get('per_page', 10);

            $allowedSortColumns = ['created_at', 'updated_at', 'document_no', 'subject', 'date_received'];
            if (!in_array($sortBy, $allowedSortColumns)) {
                $sortBy = 'updated_at';
            }

            $query = IncomingDocumentInitial::query()
                ->select('tbl_incoming_documents_initial.*', 'users.name as received_by_name')
                ->leftJoin('users', function ($join) {
                    $join->on('tbl_incoming_documents_initial.receiving_office', '=', 'users.user_dept');
                });

            // 🔥 MODIFIED: Join with final action history to get complete action details
            $query->leftJoinSub(
                DB::table('tbl_incoming_document_final_action_history')
                    ->select(
                        'fk_incoming_initial_id',
                        DB::raw('MAX(updated_at) as latest_action_at'),
                        DB::raw("STRING_AGG(DISTINCT office_name, ', ') as acted_offices"),
                        // 🎯 NEW: Add aggregated compliance status
                        DB::raw("BOOL_OR(no_compliance) as has_no_compliance_submission"),
                        DB::raw("BOOL_OR(document_type IS NOT NULL) as has_instruction_submission")
                    )
                    ->where(function ($q) {
                        $q->where('no_compliance', true)
                            ->orWhereNotNull('document_type')
                            ->orWhereNotNull('instructions_for_final_action');
                    })
                    ->groupBy('fk_incoming_initial_id'),
                'latest_fah',
                function ($join) {
                    $join->on('tbl_incoming_documents_initial.incoming_initial_id', '=', 'latest_fah.fk_incoming_initial_id');
                }
            )
                ->addSelect(
                    'latest_fah.latest_action_at',
                    'latest_fah.acted_offices',
                    'latest_fah.has_no_compliance_submission',
                    'latest_fah.has_instruction_submission'
                );

            // 🔥 MODIFIED: Include documents where EITHER:
            // 1. There's a final action history record (with actual submission), OR
            // 2. Status is CLOSED_MGB_EMB (action completed by ORED)
            $query->where(function ($q) {
                $q->whereNotNull('latest_fah.fk_incoming_initial_id')
                    ->orWhere('tbl_incoming_documents_initial.status', 'CLOSED_MGB_EMB');
            });

            // Apply Confidential Filter
            $query = $this->applyConfidentialFilter($query, $userDept);

            // Sort by action date OR updated_at for MGB/EMB documents
            $query->orderByRaw('COALESCE(latest_fah.latest_action_at, tbl_incoming_documents_initial.updated_at) DESC');

            if ($sortBy !== 'updated_at') {
                $query->orderBy($sortBy, $sortOrder);
            }

            // Load all relationships
            $documents = $query->with([
                'oard',
                'finalAction',
                'oardReceipts',
                'rerouted',
                'documentApproval',
                'uploadingOfFinalAction',
                'uploadingOfFinalActionHistory',
                // 🎯 CRITICAL: Load final action history with office details
                'finalActionHistory' => function ($q) {
                    $q->select(
                        'fk_incoming_initial_id',
                        'office_name',
                        'no_compliance',
                        'document_type',
                        'instructions_for_final_action',
                        'date_received_by_final_action_office',
                        'time_received_by_final_action_office',
                        'updated_at'
                    )
                        ->orderByDesc('updated_at');
                },
                'reroutedReceipts',
            ])->paginate($perPage);

            // Transform documents to include computed fields
            $documents->getCollection()->transform(function ($doc) {
                // Compute current office
                $doc->current_office = null;

                if (!empty($doc->rerouted) && !empty($doc->rerouted->office_rerouted)) {
                    $doc->current_office = $doc->rerouted->office_rerouted;
                } elseif (!empty($doc->oard) && !empty($doc->oard->final_action_office)) {
                    $doc->current_office = $doc->oard->final_action_office;
                } elseif (!empty($doc->referred_office)) {
                    $doc->current_office = $doc->referred_office;
                }

                // 🎯 NEW: Add compliance summary for each document
                $doc->compliance_summary = $this->getComplianceSummary($doc);

                return $doc;
            });

            return response()->json($documents);
        } catch (\Exception $e) {
            Log::error('Error fetching acted documents: ' . $e->getMessage(), [
                'user_dept' => auth()->user()->user_dept ?? 'N/A',
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'message' => 'Error fetching acted documents',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * 🎯 NEW HELPER: Get compliance summary for a document
     */
    private function getComplianceSummary($document): array
    {
        $summary = [
            'total_offices' => 0,
            'acted_offices' => 0,
            'no_compliance_offices' => [],
            'instruction_offices' => [],
            'pending_offices' => [],
        ];

        // Get assigned final action offices
        $assignedOffices = $this->getAssignedFinalActionOffices($document);
        $summary['total_offices'] = count($assignedOffices);

        foreach ($document->finalActionHistory as $history) {
            $officeName = Str::upper(trim($history->office_name));

            if (filter_var($history->no_compliance, FILTER_VALIDATE_BOOLEAN)) {
                $summary['no_compliance_offices'][] = $officeName;
                $summary['acted_offices']++;
            } elseif ($history->document_type && $history->instructions_for_final_action) {
                $summary['instruction_offices'][] = $officeName;
                $summary['acted_offices']++;
            }
        }

        // Calculate pending offices
        $actedOffices = array_merge(
            $summary['no_compliance_offices'],
            $summary['instruction_offices']
        );

        $summary['pending_offices'] = array_diff(
            array_map(fn($o) => Str::upper(trim($o)), $assignedOffices),
            $actedOffices
        );

        return $summary;
    }
public function getDocumentCalendar(Request $request)
{
    try {
        $userDept = Str::upper(auth()->user()->user_dept);

        // Get month and year from request, default to current month
        $year = $request->get('year', date('Y'));
        $month = $request->get('month', date('m'));

        // Calculate the start and end of the month
        $startOfMonth = Carbon::create($year, $month, 1, 0, 0, 0, 'Asia/Manila');
        $endOfMonth = Carbon::create($year, $month, 1, 0, 0, 0, 'Asia/Manila')->endOfMonth();

        $query = IncomingDocumentInitial::query()
            ->select('tbl_incoming_documents_initial.*')
            ->where('status', '!=', 'CLOSED_MGB_EMB')
            ->with([
                'oard:fk_incoming_initial_id,final_action_office',
                'rerouted:fk_incoming_initial_id,office_rerouted',
                'finalActionHistory',
                'uploadingOfFinalActionHistory'
            ]);

        // Apply confidential filter
        $query = $this->applyConfidentialFilter($query, $userDept);

        // Filter documents with deadlines in the selected month
        $query->where(function ($q) use ($startOfMonth, $endOfMonth) {
            $q->whereBetween('document_deadline', [
                $startOfMonth->toDateString(),
                $endOfMonth->toDateString()
            ])
                ->orWhere(function ($q2) use ($startOfMonth, $endOfMonth) {
                    $q2->whereRaw("UPPER(arta_deadline) != 'NOT APPLICABLE'")
                        ->whereBetween('arta_deadline', [
                            $startOfMonth->toDateString(),
                            $endOfMonth->toDateString()
                        ]);
                });
        });

        $documents = $query->get();

        $calendarData = [];

        // Process each document (using EXACT same logic as getDueDocuments)
        foreach ($documents as $document) {
            $officeDueDate = $this->calculateOfficeDueDate($document);
            if (!$officeDueDate) continue;

            $assignedFinalOfficesUpper = $this->getAssignedFinalActionOffices($document);

            $completedOffices = [];
            $finalActionHistory = $document->finalActionHistory->whereNotNull('office_name');
            $uploadHistory = $document->uploadingOfFinalActionHistory->whereNotNull('office_name');

            // Determine the state of ARD routing
            $hasFinalActionOfficesAssigned = !empty($document->oard?->final_action_office);
            $isReferredToArdMs = Str::contains($document->referred_office, ['ARD MS']);
            $isReferredToArdTs = Str::contains($document->referred_office, ['ARD TS']);
            $isStillInArdRoutingPhase = ($isReferredToArdMs || $isReferredToArdTs) && !$hasFinalActionOfficesAssigned;

            // Define office groups
            $ARD_MS_GROUP = ['ADMIN DIVISION', 'FINANCE DIVISION', 'LEGAL DIVISION', 'PMD', 'RSCIG'];
            $ARD_TS_GROUP = ['CDD', 'ED', 'LPDD', 'SMD', 'OARDTS-TASK FORCE'];
            $finalOfficesUpper = array_map('strtoupper', json_decode($document->oard->final_action_office ?? '[]', true) ?? []);

            $hasArdMsDesignated = count(array_intersect($finalOfficesUpper, $ARD_MS_GROUP)) > 0;
            $hasArdTsDesignated = count(array_intersect($finalOfficesUpper, $ARD_TS_GROUP)) > 0;

            // 🎯 Get reroute information
            $reroutedOfficesRaw = $document->rerouted?->office_rerouted ?? '[]';
            $reroutedOffices = json_decode($reroutedOfficesRaw, true) ?? [];
            $reroutedOfficesUpper = array_map(fn($o) => Str::upper(trim($o)), $reroutedOffices);
            $hasActiveReroute = !empty($reroutedOffices);

            // 🎯 Helper to check if a specific office initiated the reroute
            $hasOfficeRerouted = function ($officeName) use ($document, $hasActiveReroute, $reroutedOfficesUpper) {
                if (!$hasActiveReroute) {
                    return false;
                }

                $officeUpper = Str::upper(trim($officeName));

                // Special handling for RSCIG
                if ($officeUpper === 'RSCIG') {
                    $rscigHistory = $document->finalActionHistory->first(function ($h) {
                        return Str::upper(trim($h->office_name)) === 'RSCIG';
                    });

                    if (!$rscigHistory) {
                        return false;
                    }

                    $hasNoCompliance = $rscigHistory->no_compliance === true;
                    $hasReroutedAway = !in_array('RSCIG', $reroutedOfficesUpper);

                    return $hasNoCompliance || $hasReroutedAway;
                }

                // For other offices
                $officeHistory = $document->finalActionHistory->first(function ($h) use ($officeUpper) {
                    return Str::upper(trim($h->office_name)) === $officeUpper;
                });

                if (!$officeHistory) {
                    return false;
                }

                $hasSubmittedAction = $officeHistory->instructions_for_final_action ||
                    $officeHistory->document_type ||
                    $officeHistory->no_compliance;

                return $hasSubmittedAction && !in_array($officeUpper, $reroutedOfficesUpper);
            };

            // 🔥 CRITICAL FIX: Determine completion status for each assigned office
            foreach ($assignedFinalOfficesUpper as $office) {
                $isArdRouter = in_array($office, ['ARD MS', 'ARD TS']);

                if ($isArdRouter && $isStillInArdRoutingPhase) {
                    continue;
                }

                $history = $finalActionHistory->filter(function ($h) use ($office) {
                    return Str::upper(trim($h->office_name)) === $office;
                })->sortByDesc('updated_at')->first();

                // 🔥 CRITICAL FIX: Get LATEST upload record and validate properly
                $uploadRecord = $uploadHistory->filter(function ($u) use ($office) {
                    return Str::upper(trim($u->office_name)) === $office;
                })->sortByDesc('updated_at')->first();

                $isNoCompliance = $history && filter_var($history->no_compliance, FILTER_VALIDATE_BOOLEAN);

                // ✅ FIXED: Comprehensive upload completion validation
                $isUploadComplete = false;

                if ($uploadRecord) {
                    $hasDocument = !empty($uploadRecord->final_action_document) &&
                                   $uploadRecord->final_action_document !== null;

                    $hasDate = !empty($uploadRecord->date_released) &&
                               $uploadRecord->date_released !== null;

                    $hasMode = !empty($uploadRecord->mode_of_release) &&
                               $uploadRecord->mode_of_release !== null;

                    if ($hasDocument && $hasDate && $hasMode) {
                        $modeOfRelease = is_string($uploadRecord->mode_of_release)
                            ? json_decode($uploadRecord->mode_of_release, true)
                            : $uploadRecord->mode_of_release;

                        if (is_array($modeOfRelease) && !empty($modeOfRelease)) {
                            $isUploadComplete = true;
                        } elseif (!is_array($modeOfRelease) && !empty($modeOfRelease)) {
                            $isUploadComplete = true;
                        }
                    }
                }

                $isArdRoutingAssignmentComplete = false;
                if ($office === 'ARD MS' && $hasArdMsDesignated) {
                    $isArdRoutingAssignmentComplete = true;
                }
                if ($office === 'ARD TS' && $hasArdTsDesignated) {
                    $isArdRoutingAssignmentComplete = true;
                }

                // 🎯 Check if this office rerouted the document
                $hasThisOfficeRerouted = $hasOfficeRerouted($office);

                // ✅ Office is complete if ANY of these conditions are met
                $isCompliant = $isNoCompliance ||
                               $isUploadComplete ||
                               $isArdRoutingAssignmentComplete ||
                               $hasThisOfficeRerouted;

                if ($isCompliant) {
                    $completedOffices[] = $office;
                }
            }

            // Calculate pending offices
            $pendingOffices = array_diff($assignedFinalOfficesUpper, $completedOffices);
            $finalPendingOffices = [];

            $referredOfficesList = json_decode($document->referred_office ?? '[]', true) ?? [];
            $referredOfficesUpper = array_map('strtoupper', $referredOfficesList);
            $hasRscigInReferral = in_array('RSCIG', $referredOfficesUpper);

            $rscigHistory = $document->finalActionHistory->first(function ($h) {
                return Str::upper(trim($h->office_name)) === 'RSCIG';
            });
            $hasRscigSubmittedNoCompliance = $rscigHistory && filter_var($rscigHistory->no_compliance, FILTER_VALIDATE_BOOLEAN);
            $hasRscigRerouted = $hasOfficeRerouted('RSCIG');
            $isRscigStillPending = $hasRscigInReferral && !$hasRscigRerouted && !$hasRscigSubmittedNoCompliance;

            $hasArdTsInReferral = in_array('ARD TS', $referredOfficesUpper);
            $isArdTsWaiting = $hasArdTsInReferral && !$hasArdTsDesignated;

            $hasArdMsInReferral = in_array('ARD MS', $referredOfficesUpper);
            $isArdMsWaiting = $hasArdMsInReferral && !$hasArdMsDesignated;

            if ($isStillInArdRoutingPhase && empty($document->oard?->final_action_office)) {
                $finalPendingOffices = array_filter($referredOfficesList, function ($o) use ($isRscigStillPending) {
                    $officeUpper = Str::upper(trim($o));
                    if ($officeUpper === 'RSCIG') {
                        return $isRscigStillPending;
                    }
                    return in_array($officeUpper, ['ARD MS', 'ARD TS']);
                });
            } else {
                foreach ($pendingOffices as $pendingOffice) {
                    if ($pendingOffice === 'RSCIG' && !$isRscigStillPending) {
                        continue;
                    }
                    if ($pendingOffice === 'ARD MS' && !$isArdMsWaiting) {
                        continue;
                    }
                    if ($pendingOffice === 'ARD TS' && !$isArdTsWaiting) {
                        continue;
                    }

                    $finalPendingOffices[] = $pendingOffice;
                }

                // 🔥 CRITICAL FIX: Add rerouted offices with completion check
                if ($hasActiveReroute) {
                    foreach ($reroutedOfficesUpper as $reroutedOffice) {
                        // Check if this rerouted office has completed their action
                        $reroutedHistory = $finalActionHistory->filter(function ($h) use ($reroutedOffice) {
                            return Str::upper(trim($h->office_name)) === $reroutedOffice;
                        })->sortByDesc('updated_at')->first();

                        $reroutedUploadRecord = $uploadHistory->filter(function ($u) use ($reroutedOffice) {
                            return Str::upper(trim($u->office_name)) === $reroutedOffice;
                        })->sortByDesc('updated_at')->first();

                        $reroutedHasNoCompliance = $reroutedHistory && filter_var($reroutedHistory->no_compliance, FILTER_VALIDATE_BOOLEAN);

                        $reroutedIsUploadComplete = false;
                        if ($reroutedUploadRecord) {
                            $hasDocument = !empty($reroutedUploadRecord->final_action_document);
                            $hasDate = !empty($reroutedUploadRecord->date_released);
                            $hasMode = !empty($reroutedUploadRecord->mode_of_release);

                            if ($hasDocument && $hasDate && $hasMode) {
                                $modeOfRelease = is_string($reroutedUploadRecord->mode_of_release)
                                    ? json_decode($reroutedUploadRecord->mode_of_release, true)
                                    : $reroutedUploadRecord->mode_of_release;

                                if (is_array($modeOfRelease) && !empty($modeOfRelease)) {
                                    $reroutedIsUploadComplete = true;
                                } elseif (!is_array($modeOfRelease) && !empty($modeOfRelease)) {
                                    $reroutedIsUploadComplete = true;
                                }
                            }
                        }

                        // Only add rerouted office if they haven't completed their action
                        $reroutedIsComplete = $reroutedHasNoCompliance || $reroutedIsUploadComplete;

                        if (!$reroutedIsComplete && !in_array($reroutedOffice, $finalPendingOffices)) {
                            $finalPendingOffices[] = $reroutedOffice;
                        }
                    }
                }

                if ($isRscigStillPending && !in_array('RSCIG', $finalPendingOffices)) {
                    $finalPendingOffices[] = 'RSCIG';
                }
                if ($isArdTsWaiting && !in_array('ARD TS', $finalPendingOffices)) {
                    $finalPendingOffices[] = 'ARD TS';
                }
                if ($isArdMsWaiting && !in_array('ARD MS', $finalPendingOffices)) {
                    $finalPendingOffices[] = 'ARD MS';
                }
            }

            $finalPendingOffices = collect($finalPendingOffices)
                ->unique()
                ->map(fn($o) => Str::upper(trim($o)))
                ->filter()
                ->values()
                ->toArray();

            // Only include documents with pending offices
            if (!empty($finalPendingOffices)) {
                $dateKey = $officeDueDate->format('Y-m-d');

                if (!isset($calendarData[$dateKey])) {
                    $calendarData[$dateKey] = [];
                }

                $calendarData[$dateKey][] = [
                    'id' => $document->incoming_initial_id,
                    'documentNo' => $document->document_no,
                    'subject' => $document->subject,
                    'dueDate' => $officeDueDate->toDateString(),
                    'artaDeadline' => $document->arta_deadline,
                    'pendingFinalActionOffices' => $finalPendingOffices,
                ];
            }
        }

        return response()->json([
            'year' => (int)$year,
            'month' => (int)$month,
            'documents' => $calendarData
        ]);
    } catch (\Exception $e) {
        Log::error('Error fetching calendar data: ' . $e->getMessage(), [
            'user_dept' => auth()->user()->user_dept ?? 'N/A',
            'trace' => $e->getTraceAsString()
        ]);
        return response()->json([
            'message' => 'Error fetching calendar data',
            'error' => $e->getMessage()
        ], 500);
    }
}

    private function calculatePendingOffices($document, $assignedFinalOfficesUpper): array
    {
        $completedOffices = [];
        $finalActionHistory = $document->finalActionHistory->whereNotNull('office_name');
        $uploadHistory = $document->uploadingOfFinalActionHistory->whereNotNull('office_name');

        $hasFinalActionOfficesAssigned = !empty($document->oard?->final_action_office);
        $isReferredToArdMs = Str::contains($document->referred_office, ['ARD MS']);
        $isReferredToArdTs = Str::contains($document->referred_office, ['ARD TS']);
        $isStillInArdRoutingPhase = ($isReferredToArdMs || $isReferredToArdTs) && !$hasFinalActionOfficesAssigned;

        $ARD_MS_GROUP = ['ADMIN DIVISION', 'FINANCE DIVISION', 'LEGAL DIVISION', 'PMD', 'RSCIG'];
        $ARD_TS_GROUP = ['CDD', 'ED', 'LPDD', 'SMD', 'OARDTS-TASK FORCE'];
        $finalOfficesUpper = array_map('strtoupper', json_decode($document->oard->final_action_office ?? '[]', true) ?? []);

        $hasArdMsDesignated = count(array_intersect($finalOfficesUpper, $ARD_MS_GROUP)) > 0;
        $hasArdTsDesignated = count(array_intersect($finalOfficesUpper, $ARD_TS_GROUP)) > 0;

        // 🎯 NEW: Get rerouted offices info
        $reroutedOfficesRaw = $document->rerouted?->office_rerouted ?? '[]';
        $reroutedOffices = json_decode($reroutedOfficesRaw, true) ?? [];
        $reroutedOfficesUpper = array_map(fn($o) => Str::upper(trim($o)), $reroutedOffices);
        $hasActiveReroute = !empty($reroutedOffices);

        // 🎯 NEW: Helper function to check if an office has rerouted
        $hasOfficeRerouted = function ($officeName) use ($document, $hasActiveReroute, $reroutedOfficesUpper) {
            if (!$hasActiveReroute) {
                return false;
            }

            $officeUpper = Str::upper(trim($officeName));

            // Check if this office has a final action history entry
            $officeHistory = $document->finalActionHistory->first(function ($h) use ($officeUpper) {
                return Str::upper(trim($h->office_name)) === $officeUpper;
            });

            if (!$officeHistory) {
                return false;
            }

            // If they submitted action AND there's a reroute AND they're NOT in the destination
            $hasSubmittedAction = $officeHistory->instructions_for_final_action ||
                $officeHistory->document_type ||
                $officeHistory->no_compliance;

            // They rerouted if they submitted action and are NOT in the rerouted destination list
            return $hasSubmittedAction && !in_array($officeUpper, $reroutedOfficesUpper);
        };

        foreach ($assignedFinalOfficesUpper as $office) {
            $isArdRouter = in_array($office, ['ARD MS', 'ARD TS']);

            if ($isArdRouter && $isStillInArdRoutingPhase) {
                continue;
            }

            $history = $finalActionHistory->filter(function ($h) use ($office) {
                return Str::upper(trim($h->office_name)) === $office;
            })->sortByDesc('updated_at')->first();

            $upload = $uploadHistory->where('office_name', $office)->first();

            $isNoCompliance = $history && filter_var($history->no_compliance, FILTER_VALIDATE_BOOLEAN);
            $isUploadComplete = $upload && $upload->final_action_document;

            $isArdRoutingAssignmentComplete = false;
            if ($office === 'ARD MS' && $hasArdMsDesignated) {
                $isArdRoutingAssignmentComplete = true;
            }
            if ($office === 'ARD TS' && $hasArdTsDesignated) {
                $isArdRoutingAssignmentComplete = true;
            }

            // 🎯 NEW: Check if this office has rerouted
            $hasThisOfficeRerouted = $hasOfficeRerouted($office);

            $isCompliant = ($history && (
                $isNoCompliance ||
                ($history->instructions_for_final_action && $history->document_type && $isUploadComplete)
            )) || $isArdRoutingAssignmentComplete || $hasThisOfficeRerouted; // ✅ Mark as complete if rerouted

            if ($isCompliant) {
                $completedOffices[] = $office;
            }
        }

        $pendingOffices = array_diff($assignedFinalOfficesUpper, $completedOffices);
        $finalPendingOffices = [];

        $referredOfficesList = json_decode($document->referred_office ?? '[]', true) ?? [];
        $referredOfficesUpper = array_map('strtoupper', $referredOfficesList);
        $hasRscigInReferral = in_array('RSCIG', $referredOfficesUpper);

        $rscigHistory = $document->finalActionHistory->first(function ($h) {
            return Str::upper(trim($h->office_name)) === 'RSCIG';
        });
        $hasRscigSubmittedNoCompliance = $rscigHistory && filter_var($rscigHistory->no_compliance, FILTER_VALIDATE_BOOLEAN);
        $hasRscigRerouted = $hasOfficeRerouted('RSCIG');
        $isRscigStillPending = $hasRscigInReferral && !$hasRscigRerouted && !$hasRscigSubmittedNoCompliance;

        $hasArdTsInReferral = in_array('ARD TS', $referredOfficesUpper);
        $isArdTsWaiting = $hasArdTsInReferral && !$hasArdTsDesignated;

        $hasArdMsInReferral = in_array('ARD MS', $referredOfficesUpper);
        $isArdMsWaiting = $hasArdMsInReferral && !$hasArdMsDesignated;

        if ($isStillInArdRoutingPhase && empty($document->oard?->final_action_office)) {
            $finalPendingOffices = array_filter($referredOfficesList, function ($o) use ($isRscigStillPending) {
                $officeUpper = Str::upper(trim($o));
                if ($officeUpper === 'RSCIG') {
                    return $isRscigStillPending;
                }
                return in_array($officeUpper, ['ARD MS', 'ARD TS']);
            });
        } else {
            foreach ($pendingOffices as $pendingOffice) {
                if ($pendingOffice === 'RSCIG' && !$isRscigStillPending) {
                    continue;
                }
                if ($pendingOffice === 'ARD MS' && !$isArdMsWaiting) {
                    continue;
                }
                if ($pendingOffice === 'ARD TS' && !$isArdTsWaiting) {
                    continue;
                }

                $finalPendingOffices[] = $pendingOffice;
            }

            // 🎯 NEW: Add rerouted offices if they exist and aren't already in the list
            if ($hasActiveReroute) {
                foreach ($reroutedOfficesUpper as $reroutedOffice) {
                    // Only add if not already in final action offices originally
                    if (!in_array($reroutedOffice, $finalOfficesUpper) && !in_array($reroutedOffice, $finalPendingOffices)) {
                        $finalPendingOffices[] = $reroutedOffice;
                    }
                }
            }

            if ($isRscigStillPending && !in_array('RSCIG', $finalPendingOffices)) {
                $finalPendingOffices[] = 'RSCIG';
            }
            if ($isArdTsWaiting && !in_array('ARD TS', $finalPendingOffices)) {
                $finalPendingOffices[] = 'ARD TS';
            }
            if ($isArdMsWaiting && !in_array('ARD MS', $finalPendingOffices)) {
                $finalPendingOffices[] = 'ARD MS';
            }
        }

        return collect($finalPendingOffices)
            ->unique()
            ->map(fn($o) => Str::upper(trim($o)))
            ->filter()
            ->values()
            ->toArray();
    }
    public function getSubjectSuggestions(Request $request)
    {
        try {
            $search = strtolower($request->query('query', ''));

            $suggestions = IncomingDocumentInitial::select('subject')
                ->whereRaw('LOWER(subject) LIKE ?', ["%{$search}%"])
                ->distinct()
                ->orderBy('subject')
                ->limit(10)
                ->get()
                ->pluck('subject');

            return response()->json($suggestions);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error fetching subject suggestions'], 500);
        }
    }

    public function printDocument($id)
    {
        try {
            $document = IncomingDocumentInitial::query()
                ->select('tbl_incoming_documents_initial.*')
                ->leftJoin('users', function ($join) {
                    $join->on('tbl_incoming_documents_initial.receiving_office', '=', 'users.user_dept');
                })
                ->addSelect('users.name as received_by_name')
                ->with([
                    'oard',
                    'finalAction',
                    'rerouted',
                    'oardReceipts',
                    'reroutedReceipts',
                    'documentApproval',
                    'uploadingOfFinalAction',
                    'finalActionHistory'
                ])
                ->findOrFail($id);

            $pdf = PDF::loadView('documents.pdfprint', ['document' => $document]);
            $pdf->setPaper('folio', 'portrait');
            $pdf->setOptions([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => true,
                'defaultFont' => 'Arial',
                'dpi' => 110,
                'defaultPaperSize' => 'folio',
                'chroot' => public_path(),
            ]);

            if ($document->uploadingOfFinalAction && $document->uploadingOfFinalAction->final_action_document) {
                $finalActionPath = storage_path('app/public/' . $document->uploadingOfFinalAction->final_action_document);
                if (file_exists($finalActionPath)) {
                    $mainPdfContent = $pdf->output();
                    $tempMain = tempnam(sys_get_temp_dir(), 'main_');
                    file_put_contents($tempMain, $mainPdfContent);

                    $mergedPdf = new Fpdi();

                    $pageCount = $mergedPdf->setSourceFile($tempMain);
                    for ($i = 1; $i <= $pageCount; $i++) {
                        $template = $mergedPdf->importPage($i);
                        $size = $mergedPdf->getTemplateSize($template);
                        $mergedPdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                        $mergedPdf->useTemplate($template);
                    }

                    $pageCount = $mergedPdf->setSourceFile($finalActionPath);
                    for ($i = 1; $i <= $pageCount; $i++) {
                        $template = $mergedPdf->importPage($i);
                        $size = $mergedPdf->getTemplateSize($template);
                        $mergedPdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                        $mergedPdf->useTemplate($template);
                    }

                    unlink($tempMain);

                    return response($mergedPdf->Output('S'), 200, [
                        'Content-Type' => 'application/pdf',
                        'Content-Disposition' => 'inline; filename="document-' . $document->document_no . '.pdf"'
                    ]);
                }
            }

            return $pdf->stream('document-' . $document->document_no . '.pdf');
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error generating PDF',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function generateDocumentNumber()
    {
        try {
            $year = date('Y');
            $month = date('m');

            $lastDoc = DB::connection('pgsql_third')
                ->table('tbl_incoming_documents_initial')
                ->where('document_no', 'LIKE', "$year-$month-%")
                ->orderBy('document_no', 'desc')
                ->first();

            $sequence = $lastDoc ? ((int) substr($lastDoc->document_no, -4)) + 1 : 1;

            $documentNo = sprintf('%d-%02d-%04d', $year, $month, $sequence);

            return response()->json(['document_no' => $documentNo], 200);
        } catch (\Exception $e) {
            Log::error('Document number generation error: ' . $e->getMessage());
            return response()->json([
                'error' => 'Error generating document number',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function getUserDepartment()
    {
        try {
            $user = auth()->user();
            if (!$user) {
                return response()->json(['error' => 'Unauthorized'], 401);
            }

            return response()->json([
                'user_dept' => $user->user_dept,
                'department' => $user->department
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error fetching user department'], 500);
        }
    }

    protected function getFinalActionMapping(): array
    {
        $ARD_MS_GROUP = ['Admin Division', 'Finance Division', 'Legal Division', 'PMD', 'RSCIG'];
        $ARD_TS_GROUP = ['CDD', 'ED', 'LPDD', 'SMD', 'OARDTS-Task Force'];

        return [
            'ARD MS' => $ARD_MS_GROUP,
            'ARD TS' => $ARD_TS_GROUP,
        ];
    }

    /**
     * Checks if the final action office selection is valid based on user's department
     */
    protected function isFinalActionOfficeSelectionValid(array $referredOffices, array $finalActionOffices, string $userDept, int $documentId): bool
    {
        $userDept = Str::upper(trim($userDept));
        $mapping = $this->getFinalActionMapping();

        // Fetch the document to check current saved state
        $document = IncomingDocumentInitial::with('oard')->find($documentId);
        if (!$document) return false;

        // Clean and uppercase submitted offices
        $submittedOfficesUpper = array_map(fn($office) => Str::upper(trim($office)), $finalActionOffices);
        $submittedOfficesUpper = array_filter($submittedOfficesUpper);

        // Get and clean existing offices from DB
        $existingRaw = $document->oard->final_action_office ?? '[]';
        $existingOffices = json_decode($existingRaw, true) ?? [];
        $existingOfficesUpper = array_map(fn($office) => Str::upper(trim($office)), $existingOffices);
        $existingOfficesUpper = array_filter($existingOfficesUpper);

        // Check if submission is identical to existing (no changes)
        $officesAdded = array_diff($submittedOfficesUpper, $existingOfficesUpper);
        $officesRemoved = array_diff($existingOfficesUpper, $submittedOfficesUpper);

        if (empty($officesAdded) && empty($officesRemoved)) {
            return true; // No changes detected. Allow submission.
        }

        // If there ARE changes, validation proceeds based on user role
        if ($userDept === 'ORED' || $userDept === 'RSCIG' || !in_array($userDept, ['ARD MS', 'ARD TS'])) {
            return false;
        }

        // ARD Router Check: Must be ARD MS/TS AND document must be referred to them
        $referredOfficesUpper = array_map(fn($office) => Str::upper(trim($office)), $referredOffices);
        if (!in_array($userDept, $referredOfficesUpper)) {
            return false;
        }

        // 🎯 CRITICAL FIX: Only validate offices that THIS user is adding, not existing ones from other ARD offices
        $currentUserGroup = ($userDept === 'ARD MS') ? $mapping['ARD MS'] : $mapping['ARD TS'];
        $currentUserGroupOfficesUpper = array_map(fn($office) => Str::upper(trim($office)), $currentUserGroup);

        // Validate ONLY the newly added offices (not the existing ones)
        foreach ($officesAdded as $newOffice) {
            if (!in_array($newOffice, $currentUserGroupOfficesUpper)) {
                return false; // User tried to add an office outside their group
            }
        }

        // Allow the submission if:
        // 1. User is not removing any offices (they can add to existing selection)
        // 2. All offices they're adding are within their group
        return true;
    }

    /**
     * Store new incoming document with closure logic
     */
    public function show($id)
    {
        try {
            $userDept = Str::upper(auth()->user()->user_dept);

            // STEP 1: Check confidential access FIRST (without loading relationships)
            $accessQuery = IncomingDocumentInitial::where('incoming_initial_id', $id);
            $accessQuery = $this->applyConfidentialFilter($accessQuery, $userDept);

            if ($accessQuery->count() === 0) {
                Log::warning('Access denied for document view', [
                    'document_id' => $id,
                    'user_dept' => $userDept,
                ]);
                return response()->json([
                    'message' => 'Access denied',
                    'error' => 'You do not have permission to view this document.'
                ], 403);
            }

            // STEP 2: ONLY AFTER access is confirmed, load the document with all relationships
            $document = IncomingDocumentInitial::query()
                ->select('tbl_incoming_documents_initial.*')
                ->leftJoin('users', function ($join) {
                    $join->on('tbl_incoming_documents_initial.receiving_office', '=', 'users.user_dept');
                })
                ->addSelect('users.name as received_by_name')
                ->with([
                    'oard',
                    'finalAction',
                    'oardReceipts',
                    'rerouted',
                    'documentApproval',
                    'uploadingOfFinalAction',
                    'uploadingOfFinalActionHistory',
                    // ✅ CRITICAL: Load ALL final action history records, regardless of user
                    'finalActionHistory' => function ($query) {
                        $query->orderByDesc('updated_at')
                            ->orderByDesc('created_at');
                    },
                    'reroutedReceipts',
                ])
                ->findOrFail($id);

            // ✅ DEBUG: Verify final_action_history is loaded
            Log::info('Final Action History Loaded', [
                'document_id' => $id,
                'user_dept' => $userDept,
                'history_count' => $document->finalActionHistory?->count() ?? 0,
                'history_offices' => $document->finalActionHistory?->pluck('office_name')->toArray() ?? [],
                'history_details' => $document->finalActionHistory?->map(fn($h) => [
                    'office' => $h->office_name,
                    'date_received' => $h->date_received_by_final_action_office,
                    'updated_at' => $h->updated_at,
                    'created_at' => $h->created_at,
                    'no_compliance' => $h->no_compliance,
                    'document_type' => $h->document_type,
                ])->toArray() ?? [],
            ]);

            // Compute current office
            $document->current_office = null;
            if (!empty($document->rerouted) && !empty($document->rerouted->office_rerouted)) {
                $document->current_office = $document->rerouted->office_rerouted;
            } elseif (!empty($document->oard) && !empty($document->oard->final_action_office)) {
                $document->current_office = $document->oard->final_action_office;
            } elseif (!empty($document->referred_office)) {
                $document->current_office = $document->referred_office;
            }

            Log::info('Document fetched successfully', [
                'document_id' => $id,
                'user_dept' => $userDept,
                'has_final_action_history' => !empty($document->finalActionHistory),
                'final_action_history_count' => $document->finalActionHistory?->count() ?? 0,
            ]);

            return response()->json($document);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            Log::warning('Document not found', [
                'document_id' => $id,
                'user_dept' => auth()->user()->user_dept ?? 'N/A',
            ]);
            return response()->json([
                'message' => 'Document not found'
            ], 404);
        } catch (\Exception $e) {
            Log::error('Error fetching document: ' . $e->getMessage(), [
                'document_id' => $id,
                'user_dept' => auth()->user()->user_dept ?? 'N/A',
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'message' => 'Error fetching document',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    public function store(Request $request)
    {
        $user = auth()->user();
        $userDept = strtoupper($user->user_dept ?? '');
        $authorizedCreators = ['ORED', 'RECORDS UNIT'];

        if (!in_array($userDept, $authorizedCreators)) {
            Log::warning("Unauthorized document creation attempt", [
                'user_id' => $user->id,
                'user_name' => $user->name,
                'department' => $user->user_dept,
                'ip_address' => $request->ip()
            ]);

            return response()->json([
                'message' => 'Unauthorized to create documents',
                'error' => 'Only Records Unit and ORED can create new incoming documents.'
            ], 403);
        }

        $validatedData = $request->validate([
            'receivingOffice' => 'required|string',
            'documentNo' => 'required|string|unique:pgsql_third.tbl_incoming_documents_initial,document_no',
            'dateReceived' => 'nullable|date',
            'timeReceived' => 'nullable|string',
            'documentDeadline' => 'nullable|date',
            'artaDeadline' => 'nullable|string',
            'documentClassification' => 'nullable|string',
            'subject' => [
                'required',
                'string',
                Rule::unique('pgsql_third.tbl_incoming_documents_initial')->where(function ($query) use ($request) {
                    $query->whereRaw('LOWER(subject) = ?', [strtolower($request->input('subject'))]);
                }),
            ],
            'senderName' => 'required|string',
            'originalDocument' => 'required|file|mimes:pdf,doc,docx|max:10240',
            'dateReceivedByOredOrHea' => 'nullable|date',
            'timeReceivedByOredOrHea' => 'nullable|string',
            'remarksFromOredOrHea' => 'nullable|string',
            'referredTo' => 'nullable|json',
            'date_released_to_bureaus' => 'nullable|date',
            'time_released_to_bureaus' => 'nullable|string',
            'redInstructions' => 'nullable|json',
            'redInstructionsRemark' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            // Determine initial referred offices and status
            $referredOffices = json_decode($request->input('referredTo', '[]'), true) ?? [];
            $documentStatus = 'OPEN';
            $isOred = Str::upper($validatedData['receivingOffice']) === 'ORED';

            // --- FIX: Logic to force referral to ORED if Records Unit created the document ---
            $isCreatedByRecordsUnit = Str::upper($userDept) === 'RECORDS UNIT';

            if ($isCreatedByRecordsUnit) {
                // Force the referred office list to be just ORED
                $referredOffices = ['ORED'];
                // Enforce the date/time received by ORED to be null/empty, as ORED hasn't received it yet
                $request->merge([
                    'dateReceivedByOredOrHea' => null,
                    'timeReceivedByOredOrHea' => null,
                ]);
            }

            // Document closes immediately if ORED refers to MGB/EMB
            if ($isOred && $this->shouldCloseDocument($referredOffices)) {
                if (!$request->input('date_released_to_bureaus') || !$request->input('time_released_to_bureaus')) {
                    DB::rollBack();
                    return response()->json([
                        'message' => 'Validation error',
                        'error' => 'Date and time released to bureaus are required when referring to MGB/EMB.'
                    ], 422);
                }
                $documentStatus = 'CLOSED_MGB_EMB';
            }

            // Handle file upload
            $originalDocumentPath = null;
            if ($request->hasFile('originalDocument')) {
                $file = $request->file('originalDocument');
                $filename = time() . '_' . $file->getClientOriginalName();
                $file->storeAs('original_documents', $filename, 'public');
                $originalDocumentPath = $filename;
            }

            // Ensure the referredOffices array is JSON encoded for database storage
            $referredOfficesJson = json_encode($referredOffices);

            // Create the main document
            $document = IncomingDocumentInitial::create([
                'receiving_office' => $validatedData['receivingOffice'],
                'document_no' => $validatedData['documentNo'],
                'date_received' => $validatedData['dateReceived'],
                'time_received' => $validatedData['timeReceived'],
                'document_deadline' => $request->input('documentDeadline'),
                'arta_deadline' => $validatedData['artaDeadline'],
                'document_classification' => $validatedData['documentClassification'],
                'date_received_by_ored_or_hea' => $request->input('dateReceivedByOredOrHea'),
                'time_received_by_ored_or_hea' => $request->input('timeReceivedByOredOrHea'),
                'subject' => $validatedData['subject'],
                'name_of_sender_and_address_or_office' => $validatedData['senderName'],
                'original_document' => $originalDocumentPath,
                'remarks_from_ored_or_hea' => $request->input('remarksFromOredOrHea'),
                'referred_office' => $referredOfficesJson,
                'date_released_to_bureaus' => $request->input('date_released_to_bureaus'),
                'time_released_to_bureaus' => $request->input('time_released_to_bureaus'),
                'red_instructions_type' => $request->input('redInstructions'),
                'red_instructions_remarks' => $request->input('redInstructionsRemark'),
                'status' => $documentStatus,
            ]);

            // Create related records if provided
            if ($request->filled('oard')) {
                $document->oard()->create($request->input('oard'));
            }

            if ($request->filled('finalAction')) {
                $finalActionData = $request->input('finalAction');
                $document->finalAction()->create($finalActionData);

                $historyData = array_merge($finalActionData, [
                    'fk_incoming_initial_id' => $document->incoming_initial_id,
                    'office_name' => auth()->user()->user_dept,
                ]);
                IncomingDocumentFinalActionHistory::create($historyData);
            }

            if ($request->filled('rerouted')) {
                $document->rerouted()->create($request->input('rerouted'));
            }

            if ($request->filled('documentApproval')) {
                $document->documentApproval()->create($request->input('documentApproval'));
            }

            if ($request->filled('uploadingOfFinalAction')) {
                $document->uploadingOfFinalAction()->create($request->input('uploadingOfFinalAction'));
            }

            DB::commit();

            // Load relationships and compute current office
            $document->load([
                'oard',
                'finalAction',
                'rerouted',
                'oardReceipts',
                'reroutedReceipts',
                'documentApproval',
                'uploadingOfFinalAction',
                'uploadingOfFinalActionHistory',
                'finalActionHistory'
            ]);

            $document->current_office = null;
            if (!empty($document->rerouted) && !empty($document->rerouted->office_rerouted)) {
                $document->current_office = $document->rerouted->office_rerouted;
            } elseif (!empty($document->oard) && !empty($document->oard->final_action_office)) {
                $document->current_office = $document->oard->final_action_office;
            } elseif (!empty($document->referred_office)) {
                $document->current_office = $document->referred_office;
            }

            // Log the action
            Logs::create([
                'user_id' => auth()->id(),
                'action' => 'Created new document with ID: ' . $document->incoming_initial_id .
                    ' and Document No: ' . $document->document_no .
                    ' (Status: ' . $documentStatus . ')',
                'action_author' => auth()->user()->name ?? 'System',
            ]);

            Log::info("Document created successfully", [
                'document_id' => $document->incoming_initial_id,
                'document_no' => $document->document_no,
                'created_by' => $user->name,
                'department' => $user->user_dept,
                'status' => $documentStatus,
                'referred_to' => $referredOffices
            ]);

            return response()->json([
                'message' => 'Document created successfully',
                'document' => $document,
                'status' => $documentStatus
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error("Document creation failed", [
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'message' => 'Error creating document',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    private function hasOfficeCompletedUpload(string $userDept, IncomingDocumentInitial $document): bool
    {
        $userDeptUpper = Str::upper($userDept);

        $uploadRecord = IncomingDocumentUploadingOfFinalActionHistory::where('fk_incoming_initial_id', $document->incoming_initial_id)
            ->where(DB::raw('UPPER(office_name)'), $userDeptUpper)
            ->whereNotNull('final_action_document')
            ->whereNotNull('date_released')
            ->whereNotNull('mode_of_release')
            ->first();

        return $uploadRecord !== null;
    }

    private function haveAllFinalActionOfficesUploadedDocuments(IncomingDocumentInitial $document): bool
    {
        // 1. Get all assigned Final Action Offices
        $finalOfficesRaw = $document->oard->final_action_office ?? '[]';
        $finalOffices = json_decode($finalOfficesRaw, true) ?? [];
        $assignedOfficesUpper = array_map(fn($o) => Str::upper(trim($o)), $finalOffices);

        if (empty($assignedOfficesUpper)) {
            return false;
        }

        // 2. Get offices that completed uploads (with all required data)
        $completedUploads = IncomingDocumentUploadingOfFinalActionHistory::where('fk_incoming_initial_id', $document->incoming_initial_id)
            ->whereNotNull('final_action_document')
            ->whereNotNull('date_released')
            ->whereNotNull('mode_of_release')
            ->distinct()
            ->pluck('office_name')
            ->map(fn($name) => Str::upper(trim($name)))
            ->unique()
            ->toArray();

        // 3. Check if all assigned offices have uploaded
        $uncompletedOffices = array_diff($assignedOfficesUpper, $completedUploads);

        // ✅ LOG FOR DEBUGGING
        Log::info('Upload completion check', [
            'document_id' => $document->incoming_initial_id,
            'assigned_offices' => $assignedOfficesUpper,
            'completed_uploads' => $completedUploads,
            'uncompleted' => $uncompletedOffices
        ]);

        return empty($uncompletedOffices);
    }
/**
 * Check if user can update ORED-controlled fields based on ORED's referral
 */
private function canUserUpdateOredFields(string $userDept, IncomingDocumentInitial $document): bool
{
    $userDeptUpper = Str::upper($userDept);
    
    // ORED and Records Unit can always update ORED fields
    if ($userDeptUpper === 'ORED' || $userDeptUpper === 'RECORDS UNIT') {
        return true;
    }
    
    // Get referred offices from ORED
    $referredOffices = json_decode($document->referred_office ?? '[]', true) ?? [];
    $referredOfficesUpper = array_map(fn($o) => Str::upper(trim($o)), $referredOffices);
    
    // If no referrals exist yet, only ORED can update
    if (empty($referredOfficesUpper)) {
        return false;
    }
    
    // Special logic for ARD MS, ARD TS, and RSCIG
    // These offices can ONLY update if they are explicitly referred to
    $restrictedOffices = ['ARD MS', 'ARD TS', 'RSCIG'];
    
    if (in_array($userDeptUpper, $restrictedOffices)) {
        // They can only update if they are explicitly in the referral list
        return in_array($userDeptUpper, $referredOfficesUpper);
    }
    
    // For other offices, if they're in the referral list, they can update
    return in_array($userDeptUpper, $referredOfficesUpper);
}
    
   public function update(Request $request, $id)
{
    try {
        $document = IncomingDocumentInitial::with([
            'finalActionHistory',
            'oard',
            'finalAction',
            'rerouted',
            'uploadingOfFinalAction',
            'uploadingOfFinalActionHistory',
            'oardReceipts',
            'reroutedReceipts',
            'documentApproval'
        ])->findOrFail($id);

        // 🔥 NEW: Check if user is authorized to update based on ORED referral
        $userDept = auth()->user()->user_dept;
        $userDeptUpper = Str::upper($userDept);
        
        // Only check authorization for restricted offices (ARD MS, ARD TS, RSCIG)
        $restrictedOffices = ['ARD MS', 'ARD TS', 'RSCIG'];
        
        if (in_array($userDeptUpper, $restrictedOffices)) {
            if (!$this->canUserUpdateOredFields($userDept, $document)) {
                $referredOffices = json_decode($document->referred_office ?? '[]', true) ?? [];
                
                Log::warning("Unauthorized update attempt - office not referred by ORED", [
                    'user_id' => auth()->id(),
                    'user_name' => auth()->user()->name,
                    'user_dept' => $userDept,
                    'document_id' => $id,
                    'document_no' => $document->document_no,
                    'referred_offices' => $referredOffices,
                    'ip_address' => $request->ip()
                ]);
                
                return response()->json([
                    'message' => 'Access denied',
                    'error' => 'You can only edit documents that are currently assigned to your department or initially received by your department.'
                ], 403);
            }
        }

        // ... (Subject validation and pre-checks remain unchanged)
        if ($request->has('subject') && $request->filled('subject')) {
            $subjectValidationRules = [
                'subject' => [
                    'nullable',
                    'string',
                    Rule::unique('pgsql_third.tbl_incoming_documents_initial')
                        ->where(function ($query) use ($request) {
                            $query->whereRaw('LOWER(subject) = ?', [strtolower($request->input('subject'))]);
                        })
                        ->ignore($id, 'incoming_initial_id'),
                ],
            ];

            $messages = [
                'subject.unique' => 'A document with this subject already exists. Please use a different subject.',
            ];

            try {
                $subjectValidator = Validator::make($request->all(), $subjectValidationRules, $messages);

                if ($subjectValidator->fails()) {
                    return response()->json([
                        'message' => 'Validation failed',
                        'errors' => [
                            'subject' => [$subjectValidator->errors()->first('subject')]
                        ]
                    ], 422);
                }
            } catch (\Illuminate\Validation\ValidationException $e) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => [
                        'subject' => [$e->validator->errors()->first('subject')]
                    ]
                ], 422);
            }
        }

        $userDept = auth()->user()->user_dept;
        $isFinalActionAssignee = $this->isUserFinalActionAssignee($userDept, $document);
        $userDeptUpper = Str::upper($userDept);
        $isRscigUser = $userDeptUpper === 'RSCIG';

        // Check if the current request is trying to update final action fields
        $isTryingToUpdateFinalAction = $request->hasAny([
            'date_received_by_final_action_office',
            'time_received_by_final_action_office',
            'no_compliance',
            'instructions_for_final_action',
            'document_type'
        ]);

        // --- RSCIG/Final Action Pre-Validation ---
        if ($isRscigUser) {
            $this->validateRscigFinalAction($request, $document);
        }

        if ($isFinalActionAssignee && $isTryingToUpdateFinalAction && !$isRscigUser) {
            $this->validateFinalActionSubmission($request);
        }

        if ($isFinalActionAssignee && $isTryingToUpdateFinalAction) {
            $document->load('finalActionHistory');

            $latestHistory = $document->finalActionHistory()
                ->where(DB::raw('UPPER(office_name)'), $userDeptUpper)
                ->latest()
                ->first();

            $isOfficePermanentlyLocked = $latestHistory &&
                ($latestHistory->no_compliance === true || $latestHistory->no_compliance === 'true' || $latestHistory->no_compliance === 1);

            // Check for RSCIG Bypass authorization (used for the exception below)
            $referredOfficesRaw = $document->referred_office ?? '[]';
            $referredOfficesUpper = array_map(fn($o) => Str::upper(trim($o)), json_decode($referredOfficesRaw, true) ?? []);
            $isRscigBypass = in_array('RSCIG', $referredOfficesUpper);

            if ($isOfficePermanentlyLocked) {
                // Lock enforcement if the user specifically chose "No Compliance" in a prior submission
                $finalActionFieldsInRequest = collect($request->only([
                    'date_received_by_final_action_office',
                    'time_received_by_final_action_office',
                    'no_compliance', // Including no_compliance since it's the strict lock
                    'instructions_for_final_action',
                    'document_type'
                ]))->filter(function ($value) {
                    if (is_bool($value)) return $value;
                    if (is_numeric($value)) return $value > 0;
                    return !empty($value);
                })->isNotEmpty();

                if ($finalActionFieldsInRequest) {
                    return response()->json([
                        'message' => 'Action is finalized',
                        'error' => 'Your office has finalized its action via "No Compliance" and cannot edit this section.'
                    ], 403);
                }
            }
        }
        // 🎯 NEW: REROUTED RECEIPT VALIDATION LOGIC (Must run before transaction starts)
        $isReroutedDesk = $this->isUserReroutedDesk(auth()->user()->user_dept, $document);

        // Enforce receipt fields if user is the Rerouted Desk AND is submitting final action data
        if ($isReroutedDesk && $isTryingToUpdateFinalAction) {
            // Check if the receipt is already recorded for this user
            $hasRecordedReceipt = IncomingDocumentReroutedReceipt::where('fk_incoming_initial_id', $document->incoming_initial_id)
                ->where(DB::raw('UPPER(office_name)'), $userDeptUpper)
                ->exists();

            if (!$hasRecordedReceipt) {
                $rerouteReceiptValidation = Validator::make($request->all(), [
                    'date_received_by_rerouted_office' => 'required|date',
                    'time_received_by_rerouted_office' => 'required|string',
                ], [
                    'date_received_by_rerouted_office.required' => 'As the re-routed desk, you must fill in the Date Received to acknowledge receipt before taking Final Action.',
                    'time_received_by_rerouted_office.required' => 'As the re-routed desk, you must fill in the Time Received to acknowledge receipt before taking Final Action.',
                ]);

                if ($rerouteReceiptValidation->fails()) {
                    $rerouteReceiptValidation->validate(); // Throws 422 if validation fails
                }
            }
        }
        // --- PRE-TRANSACTION ENFORCEMENT END ---

        DB::beginTransaction();

        try {
            $userDept = auth()->user()->user_dept;
            $isOredUser = Str::upper($userDept) === 'ORED';
            $oldDocumentStatus = $document->status;

            // 1. Parse referred offices from request
            $referredOfficesRaw = $request->input('referredTo') ?? $request->input('referred_office') ?? $document->referred_office ?? '[]';
            $referredOffices = is_string($referredOfficesRaw) ? json_decode($referredOfficesRaw, true) : $referredOfficesRaw;
            $referredOffices = $referredOffices ?? [];

            // 2. Master Lock & ORED Reopen Logic
            $isReferredToMGBOrEMB = $this->shouldCloseDocument($referredOffices);

            $documentStatusUpdate = $document->status;

            if ($document->status === 'CLOSED_MGB_EMB') {
                if ($isOredUser) {
                    if (!$isReferredToMGBOrEMB) {
                        $documentStatusUpdate = 'OPEN';
                    } else {
                        // Doc is CLOSED_MGB_EMB and MGB/EMB is still selected. Block non-status changes.
                        if (!empty(array_diff($request->except(['referredTo']), $document->getOriginal()))) {
                            DB::rollBack();
                            return response()->json(['message' => 'Document is closed for edits', 'error' => 'The document was routed to MGB/EMB and is no longer editable.'], 403);
                        }
                    }
                } else {
                    // Block non-ORED user from editing a CLOSED_MGB_EMB document
                    DB::rollBack();
                    return response()->json(['message' => 'Document is closed', 'error' => 'This document has been referred to MGB/EMB and can no longer be edited.'], 403);
                }
            } elseif ($isOredUser && $isReferredToMGBOrEMB) {
                // ORED is closing the document now by selecting MGB/EMB
                $hasReleaseDateTime = $request->filled(['date_released_to_bureaus', 'time_released_to_bureaus']);
                if (!$hasReleaseDateTime) {
                    DB::rollBack();
                    return response()->json(['message' => 'Validation error', 'error' => 'Date and time released to bureaus are required when referring to MGB/EMB.'], 422);
                }
                $documentStatusUpdate = 'CLOSED_MGB_EMB';
            }

            // Update main document
            $updateData = $request->only([
                'receiving_office',
                'date_received',
                'time_received',
                'document_deadline',
                'document_classification',
                'subject',
                'name_of_sender_and_address_or_office',
                'date_received_by_ored_or_hea',
                'time_received_by_ored_or_hea',
                'remarks_from_ored_or_hea',
                'referred_office',
                'date_released_to_bureaus',
                'time_released_to_bureaus',
                'red_instructions_type',
                'red_instructions_remarks'
            ]);

            if ($request->has('referredTo')) {
                $updateData['referred_office'] = $request->input('referredTo');
            }
            if ($request->has('redInstructions')) {
                $updateData['red_instructions_type'] = $request->input('redInstructions');
            }
            if ($request->has('subject')) { // Include subject if it passed validation
                $updateData['subject'] = $request->input('subject');
            }

            // Ensure status field is included in the update data array
            $updateData['status'] = $documentStatusUpdate;

            if (!empty($updateData)) {
                // 1. Update the record in the database
                $document->update($updateData);

                // 2. 🎯 CRITICAL FIX: Fill the local model instance with the new data
                $document->fill($updateData);
            }

            // 🎯 FIX: START OARD DATA UPDATE LOGIC
            $currentUserDeptUpper = Str::upper($userDept);
            if (in_array($currentUserDeptUpper, ['ARD MS', 'ARD TS'])) {

                $oardData = $request->only([
                    'final_action_office',
                    'ard_instructions'
                ]);

                // 1. Update/Create the main OARD routing record first
                $document->oard()->updateOrCreate(
                    ['fk_incoming_initial_id' => $document->incoming_initial_id],
                    [
                        'final_action_office' => $oardData['final_action_office'] ?? null,
                        'ard_instructions' => $oardData['ard_instructions'] ?? null,
                    ]
                );

                // 2. Update OARD receipt if provided.
                if ($request->has('date_received_by_oard') && $request->has('time_received_by_oard')) {
                    $userOffice = auth()->user()->user_dept;

                    IncomingDocumentOardReceipt::updateOrCreate(
                        [
                            'fk_incoming_initial_id' => $document->incoming_initial_id,
                            'office_name' => $userOffice
                        ],
                        [
                            'date_received_by_oard' => $request->date_received_by_oard,
                            'time_received_by_oard' => $request->time_received_by_oard
                        ]
                    );
                }
            }
            // 🎯 FIX: END OARD DATA UPDATE LOGIC

            // Update Final Action status
            $finalActionStatusData = $request->only([
                'date_received_by_final_action_office',
                'time_received_by_final_action_office',
                'no_compliance',
                'instructions_for_final_action',
                'document_type'
            ]);

            // --- MODIFIED LOGIC BLOCK START: Update Final Action History ---
            $canCreateFinalActionHistory = $this->isUserFinalActionAssignee($userDept, $document);

            if ($canCreateFinalActionHistory && !empty(array_filter($finalActionStatusData))) {
                $userOffice = auth()->user()->user_dept;

                $historyData = array_merge($finalActionStatusData, [
                    'fk_incoming_initial_id' => $document->incoming_initial_id,
                    'office_name' => $userOffice,
                ]);

                // Use updateOrCreate on history keyed by document ID and office name
                IncomingDocumentFinalActionHistory::updateOrCreate(
                    [
                        'fk_incoming_initial_id' => $document->incoming_initial_id,
                        'office_name' => $userOffice
                    ],
                    $historyData
                );

                // Update the main finalAction table (summary table)
                $document->finalAction()->updateOrCreate(
                    ['fk_incoming_initial_id' => $document->incoming_initial_id],
                    $finalActionStatusData
                );
            }
            // --- MODIFIED LOGIC BLOCK END ---

            // --- ACTED DOCUMENT CLOSURE LOGIC (GLOBAL CHECK) ---
            $document->load('oard'); // Ensure OARD data is fresh
            $oldDocumentStatus = $document->status;
            $documentStatusUpdate = $document->status;
            $allOfficesCompleted = $this->haveAllFinalActionOfficesCompleted($document);

            // ONLY check for CLOSED_FINAL_ACTION if the document is NOT already CLOSED_MGB_EMB
            if ($documentStatusUpdate !== 'CLOSED_MGB_EMB') {

                if ($allOfficesCompleted) {
                    // Do NOT update the status to CLOSED_FINAL_ACTION if the intention is to separate status updates
                    // $documentStatusUpdate = 'CLOSED_FINAL_ACTION';
                    // We remove this line to adhere to the requirement to stop this status update.
                } elseif ($oldDocumentStatus === 'CLOSED_FINAL_ACTION' && !$allOfficesCompleted) {
                    // REOPEN logic remains vital: if it was closed and now isn't complete, it must be reopened.
                    $documentStatusUpdate = 'OPEN';
                } else {
                    $documentStatusUpdate = $oldDocumentStatus;
                }
            }
            // NOTE: The status update logic for $documentStatusUpdate has been modified to remove CLOSED_FINAL_ACTION setting.

            // Update rerouted data
            $reroutedData = $request->only([
                'date_rerouted',
                'time_rerouted',
                'office_rerouted',
            ]);

            $receiptData = $request->only([
                'date_received_by_rerouted_office',
                'time_received_by_rerouted_office'
            ]);

            // --- MODIFIED LOGIC START: Stricter check for Reroute record creation ---
            $officeReroutedArray = json_decode($reroutedData['office_rerouted'] ?? '[]', true);

            $isRerouteAction = !empty($officeReroutedArray) || !empty(array_filter($receiptData));

            if ($isRerouteAction) {
                $document->rerouted()->updateOrCreate(
                    ['fk_incoming_initial_id' => $document->incoming_initial_id],
                    [
                        'date_rerouted' => $reroutedData['date_rerouted'] ?? null,
                        'time_rerouted' => $reroutedData['time_rerouted'] ?? null,
                        'office_rerouted' => $reroutedData['office_rerouted'] ?? null,
                    ]
                );

                if (
                    !empty($receiptData['date_received_by_rerouted_office']) &&
                    !empty($receiptData['time_received_by_rerouted_office'])
                ) {
                    $userDept = auth()->user()->user_dept;

                    IncomingDocumentReroutedReceipt::updateOrCreate(
                        [
                            'fk_incoming_initial_id' => $document->incoming_initial_id,
                            'office_name' => $userDept
                        ],
                        [
                            'date_received' => $receiptData['date_received_by_rerouted_office'],
                            'time_received' => $receiptData['time_received_by_rerouted_office']
                        ]
                    );
                }
            }

            $documentApprovalData = $request->only([
                'date_received_by_oard_approval',
                'time_received_by_oard_approval',
                'oard_date_returned_to_action_office_for_revision',
                'date_received_by_oard_after_revision',
                'date_received_by_ored',
                'time_received_by_ored',
                'ored_date_returned_to_action_office_for_revision',
                'date_received_by_ored_after_revision',
                'date_released_to_action_office',
                'time_released_to_action_office',
            ]);

            // Check if the current user is authorized to update this section (ORED or ARD)
            $isAuthorizedApprovalUser = $isOredUser || in_array(Str::upper(auth()->user()->user_dept), ['ARD MS', 'ARD TS']);

            // Filter out null/empty values
            $nonEmptyApprovalData = array_filter($documentApprovalData, function ($value) {
                return !is_null($value) && $value !== '' && $value !== '[]' && (!is_array($value) || !empty($value));
            });

            if ($isAuthorizedApprovalUser && !empty($nonEmptyApprovalData)) {
                $document->documentApproval()->updateOrCreate(
                    ['fk_incoming_initial_id' => $document->incoming_initial_id],
                    $documentApprovalData
                );
            }


            $uploadingData = $request->only([
                'date_released',
                'mode_of_release',
            ]);

            $fileUploaded = false;
            if ($request->hasFile('final_action_document')) {
                $file = $request->file('final_action_document');
                $filename = time() . '_' . $file->getClientOriginalName();
                $path = $file->storeAs('final_action_documents', $filename, 'public');
                $uploadingData['final_action_document'] = $path;
                $fileUploaded = true;
            }

            $userOfficeUpper = Str::upper(auth()->user()->user_dept);

            $finalOfficesRaw = $document->oard->final_action_office ?? '[]';
            $finalOffices = array_map(fn($o) => Str::upper(trim($o)), json_decode($finalOfficesRaw, true) ?? []);
            $isOriginalFinalActionDesk = in_array($userOfficeUpper, $finalOffices);

            $reroutedOfficesRaw = $document->rerouted?->office_rerouted ?? '[]';
            $reroutedOffices = array_map(fn($o) => Str::upper(trim($o)), json_decode($reroutedOfficesRaw, true) ?? []);
            $isReroutedDesk = in_array($userOfficeUpper, $reroutedOffices);

            // --- CRITICAL FIX START: Include RSCIG Bypass in upload authorization ---
            $isRscigBypassActive = ($userOfficeUpper === 'RSCIG') && in_array('RSCIG', $referredOfficesUpper);
            $isAuthorizedUploadDesk = $isOriginalFinalActionDesk || $isReroutedDesk || $isRscigBypassActive;
            // --- CRITICAL FIX END ---

            $isUploading = $fileUploaded || !empty($uploadingData['date_released']) || !empty($uploadingData['mode_of_release']);

            // 🎯 FIX: Check if the office has already completed the full upload process (all fields present)
            $hasPreviouslyCompletedUpload = $this->hasOfficeCompletedUpload(auth()->user()->user_dept, $document);

            if ($isAuthorizedUploadDesk && $isUploading) {

                if ($hasPreviouslyCompletedUpload) {
                    // If the office has already completed all required fields for an upload, prevent further editing/uploading.
                    DB::rollBack();
                    return response()->json([
                        'message' => 'Upload already completed',
                        'error' => 'Your office has already uploaded a final action document with all required information. This section is now locked for editing.'
                    ], 403);
                }

                $existingUploadRecord = IncomingDocumentUploadingOfFinalActionHistory::where(
                    'fk_incoming_initial_id',
                    $document->incoming_initial_id
                )
                    ->where('office_name', auth()->user()->user_dept)
                    ->first();

                if ($existingUploadRecord) {
                    $historyUploadData = array_merge($uploadingData, [
                        'fk_incoming_initial_id' => $document->incoming_initial_id,
                        'office_name' => auth()->user()->user_dept,
                        // Preserve the existing document path if a new file wasn't uploaded
                        'final_action_document' => $uploadingData['final_action_document'] ?? $existingUploadRecord->final_action_document,
                    ]);

                    if (isset($historyUploadData['mode_of_release']) && is_array($historyUploadData['mode_of_release'])) {
                        $historyUploadData['mode_of_release'] = json_encode($historyUploadData['mode_of_release']);
                    }

                    $existingUploadRecord->update($historyUploadData);
                } else {
                    // ✅ ONLY CREATE NEW if no prior record exists for this office
                    $historyUploadData = array_merge($uploadingData, [
                        'fk_incoming_initial_id' => $document->incoming_initial_id,
                        'office_name' => auth()->user()->user_dept,
                        'final_action_document' => $uploadingData['final_action_document'] ?? null,
                    ]);

                    if (isset($historyUploadData['mode_of_release']) && is_array($historyUploadData['mode_of_release'])) {
                        $historyUploadData['mode_of_release'] = json_encode($historyUploadData['mode_of_release']);
                    }

                    IncomingDocumentUploadingOfFinalActionHistory::create($historyUploadData);
                }

                if (!empty($uploadingData)) {
                    // Update the main summary table for consistency
                    $document->uploadingOfFinalAction()->updateOrCreate(
                        ['fk_incoming_initial_id' => $document->incoming_initial_id],
                        $uploadingData
                    );
                }

                $document->load('uploadingOfFinalActionHistory');

                // --- Check upload completion for logging/metrics (but DO NOT set status) ---
                $latestUpload = IncomingDocumentUploadingOfFinalActionHistory::where('fk_incoming_initial_id', $document->incoming_initial_id)
                    ->where('office_name', auth()->user()->user_dept)
                    ->first();

                $uploadIsComplete = $latestUpload &&
                    $latestUpload->final_action_document &&
                    $latestUpload->date_released &&
                    $latestUpload->mode_of_release;

                if ($uploadIsComplete) {
                    Log::info("Office completed upload", [
                        'office' => auth()->user()->user_dept,
                        'document_id' => $document->incoming_initial_id
                    ]);

                    // This check for global completion is only for logging now, not for status update.
                    $allOfficesUploadComplete = $this->haveAllFinalActionOfficesUploadedDocuments($document);

                    if ($allOfficesUploadComplete && $documentStatusUpdate !== 'CLOSED_MGB_EMB') {
                        // The following line is COMMENTED OUT/REMOVED to adhere to your strict requirement:
                        // $documentStatusUpdate = 'CLOSED_FINAL_ACTION';

                        Log::info("All offices completed uploads - status remains OPEN/existing", [
                            'document_id' => $document->incoming_initial_id,
                            'new_status' => $documentStatusUpdate // Will be existing status
                        ]);
                    }
                }
            } elseif ($isUploading) {
                Log::warning("Unauthorized upload attempt by User: " . auth()->user()->user_dept, ['document_id' => $id]);
            }

            // The document status update now only reflects MGB/EMB or explicit re-openings.
            $document->update(['status' => $documentStatusUpdate]);
            $document->fill(['status' => $documentStatusUpdate]); // Fill the object instance as well

            DB::commit();

            // Load relationships
            $document->load(['oard', 'finalAction', 'rerouted', 'oardReceipts', 'reroutedReceipts', 'documentApproval', 'uploadingOfFinalAction', 'uploadingOfFinalActionHistory', 'finalActionHistory']);


            // Compute current office
            $document->current_office = null;
            if (!empty($document->rerouted) && !empty($document->rerouted->office_rerouted)) {
                $document->current_office = $document->rerouted->office_rerouted;
            } elseif (!empty($document->oard) && !empty($document->oard->final_action_office)) {
                $document->current_office = $document->oard->final_action_office;
            } elseif (!empty($document->referred_office)) {
                $document->current_office = $document->referred_office;
            }


            $statusChangeLog = ($oldDocumentStatus !== $documentStatusUpdate)
                ? " Status changed from {$oldDocumentStatus} to {$documentStatusUpdate}."
                : '';

            Logs::create([
                'user_id' => auth()->id(),
                'action' => 'Updated document with ID: ' . $document->incoming_initial_id .
                    ' and Document No: ' . $document->document_no . $statusChangeLog,
                'action_author' => auth()->user()->name ?? 'System',
            ]);

            Log::info("Document updated successfully", [
                'document_id' => $document->incoming_initial_id,
                'document_no' => $document->document_no,
                'updated_by' => auth()->user()->name,
                'department' => $userDept,
                'old_status' => $oldDocumentStatus,
                'new_status' => $documentStatusUpdate
            ]);

            return response()->json([
                'message' => 'Document updated successfully',
                'document' => $document,
                'status' => $documentStatusUpdate
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Document update error: " . $e->getMessage(), [
                'document_id' => $id,
                'user' => auth()->user()->name,
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'message' => 'Error updating document',
                'error' => $e->getMessage()
            ], 500);
        }
    } catch (\Exception $e) {
        return response()->json([
            'message' => 'Document not found',
            'error' => $e->getMessage()
        ], 404);
    }
}

    public function destroy($id)
    {
        $user = auth()->user();

        // 1. Authorization Check: Ensure the user is authenticated and has the 'Admin' role.
        // FIX: Use Str::lower() for case-insensitive comparison.
        if (!$user || Str::lower($user->role) !== 'admin') {
            Log::warning("Unauthorized deletion attempt by User ID: " . ($user->user_id ?? 'N/A') . " (Role: " . ($user->role ?? 'N/A') . ")");
            return response()->json([
                'message' => 'Unauthorized access',
                'error' => 'You do not have permission to delete documents.'
            ], 403);
        }

        try {
            // Find the document using the primary key, loading essential relationships for cleanup
            $document = IncomingDocumentInitial::with([
                'oard',
                'finalAction',
                'rerouted',
                'documentApproval',
                'finalActionHistory',
                'uploadingOfFinalAction',
                'uploadingOfFinalActionHistory',
                'oardReceipts',
                'reroutedReceipts'
            ])->findOrFail($id);

            DB::beginTransaction();

            // 2. CRITICAL CLEANUP: Delete related records to maintain database integrity.
            $document->oard()->delete();
            $document->finalAction()->delete();
            $document->rerouted()->delete();
            $document->documentApproval()->delete();
            $document->uploadingOfFinalAction()->delete();
            $document->finalActionHistory()->delete();
            $document->oardReceipts()->delete();
            $document->reroutedReceipts()->delete();
            $document->uploadingOfFinalActionHistory()->delete(); // Assuming this relationship exists

            // 3. Delete the primary document record
            $document->delete();

            // Log the action
            Logs::create([
                'user_id' => $user->user_id,
                'action' => 'PERMANENTLY DELETED document with ID: ' . $id . ' and Document No: ' . $document->document_no . ' and ALL related history.',
                'action_author' => $user->name,
            ]);

            DB::commit();

            return response()->json([
                'message' => "Document {$document->document_no} and all related records deleted successfully."
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Document not found'
            ], 404);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Document deletion failed for ID {$id}: " . $e->getMessage());
            return response()->json([
                'message' => 'Error processing deletion due to database issue.',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
