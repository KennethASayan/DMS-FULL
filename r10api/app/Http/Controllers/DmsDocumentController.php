<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Carbon\Carbon;

use App\DMS\IncomingDocumentInitial;
use App\DMS\IncomingDocumentOard;
use App\DMS\IncomingDocumentFinalAction;
use App\DMS\IncomingDocumentRerouted;
use App\DMS\IncomingDocumentDocumentApproval;
use App\DMS\IncomingDocumentUploadingOfFinalAction;
use App\DMS\IncomingDocumentFinalActionHistory;
use App\DMS\IncomingDocumentUploadingOfFinalActionHistory; // <-- CORRECTED USE STATEMENT
use App\DMS\Logs;
use Barryvdh\DomPDF\Facade\Pdf;
use setasign\Fpdi\Fpdi;


class DmsDocumentController extends Controller
{
    /**
     * List documents with relationships
     */
    public function index(Request $request)
    {
        try {
            $query = IncomingDocumentInitial::query()
                ->select('tbl_incoming_documents_initial.*')
                ->leftJoin('users', function ($join) {
                    $join->on('tbl_incoming_documents_initial.receiving_office', '=', 'users.user_dept');
                })
                ->addSelect('users.name as received_by_name')
                ->with([
                    'oard',
                    'finalAction',
                    'rerouted',
                    'documentApproval',
                    'uploadingOfFinalAction',
                    'finalActionHistory'
                ]);

            $sortBy = $request->get('sort_by', 'created_at');
            $sortOrder = $request->get('sort_order', 'DESC');
            $query->orderBy($sortBy, $sortOrder);

            $perPage = $request->get('per_page', 10);
            $documents = $query->paginate($perPage);

            // Transform results to show the correct "office" value
            $documents->getCollection()->transform(function ($doc) {
                $doc->current_office = null;

                // Priority: Rerouted (latest location) -> OARD -> Referred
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
            return response()->json([
                'message' => 'Error fetching documents',
                'error' => $e->getMessage()
            ], 500);
        }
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
            return response()->json(['error' => $e->getMessage()], 500);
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
                    'documentApproval',
                    'uploadingOfFinalAction'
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

            // If there's a final action document, merge it with the main PDF
            if ($document->uploadingOfFinalAction && $document->uploadingOfFinalAction->final_action_document) {
                $finalActionPath = storage_path('app/public/' . $document->uploadingOfFinalAction->final_action_document);
                if (file_exists($finalActionPath)) {
                    // Create temporary file for the main content
                    $mainPdfContent = $pdf->output();
                    $tempMain = tempnam(sys_get_temp_dir(), 'main_');
                    file_put_contents($tempMain, $mainPdfContent);

                    // Create new FPDI instance
                    $mergedPdf = new Fpdi();

                    // Add pages from main PDF
                    $pageCount = $mergedPdf->setSourceFile($tempMain);
                    for ($i = 1; $i <= $pageCount; $i++) {
                        $template = $mergedPdf->importPage($i);
                        $size = $mergedPdf->getTemplateSize($template);
                        $mergedPdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                        $mergedPdf->useTemplate($template);
                    }

                    // Add pages from final action PDF
                    $pageCount = $mergedPdf->setSourceFile($finalActionPath);
                    for ($i = 1; $i <= $pageCount; $i++) {
                        $template = $mergedPdf->importPage($i);
                        $size = $mergedPdf->getTemplateSize($template);
                        $mergedPdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                        $mergedPdf->useTemplate($template);
                    }

                    // Clean up temp file
                    unlink($tempMain);

                    // Output merged PDF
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

    /**
     * Generate unique document number
     */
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

    /**
     * Get authenticated user department
     */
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

    // =========================================================================
    // ROUTING LOGIC IMPLEMENTATION
    // =========================================================================

    /**
     * Defines the mapping logic for Final Action Offices based on Referred Office.
     * @return array
     */
    protected function getFinalActionMapping(): array
    {
        $ARD_MS_GROUP = ['Admin Division', 'Finance Division', 'Legal Division', 'PMD', 'RSCIG'];
        $ARD_TS_GROUP = ['CDD', 'ED', 'LPDD', 'SMD', 'OARDTS-TASK FORCE'];

        return [
            'ARD MS' => $ARD_MS_GROUP,
            'ARD TS' => $ARD_TS_GROUP,
        ];
    }

    /**
     * Check if the requested final action offices are valid based on the document's referred_office.
     */
    protected function isFinalActionOfficeSelectionValid(array $referredOffices, array $finalActionOffices, string $userDept): bool
    {
        $userDept = Str::upper($userDept);
        $mapping = $this->getFinalActionMapping();
        $referredOfficesUpper = array_map('strtoupper', $referredOffices);

        if ($userDept === 'ORED') {
            return true;
        }

        if (!in_array($userDept, ['ARD MS', 'ARD TS'])) {
            return empty($finalActionOffices);
        }

        if (!in_array($userDept, $referredOfficesUpper)) {
            return empty($finalActionOffices);
        }

        $allowedFinalActionOffices = $mapping[$userDept] ?? [];

        if (empty($allowedFinalActionOffices) && !empty($finalActionOffices)) {
            return false;
        }

        foreach ($finalActionOffices as $submittedOffice) {
            if (!in_array($submittedOffice, $allowedFinalActionOffices)) {
                Log::warning("Final Action validation failed: Submitted office '{$submittedOffice}' is not in allowed list for user '{$userDept}'.");
                return false;
            }
        }

        return true;
    }

    // =========================================================================
    // UPDATE METHOD WITH OFFICE_NAME TRACKING
    // =========================================================================

    /**
     * Update an existing document
     */
    /**
     * Update an existing document
     */
    public function update(Request $request, $id)
    {
        try {
            $document = IncomingDocumentInitial::with(['finalActionHistory'])->findOrFail($id);
            DB::beginTransaction();

            try {
                // --- SERVER-SIDE ROUTING VALIDATION ---
                $referredOfficesRaw = $document->referred_office ?? '[]';
                $referredOffices = json_decode($referredOfficesRaw, true) ?? [];

                $finalActionOfficesRaw = $request->input('final_action_office');
                $finalActionOffices = json_decode($finalActionOfficesRaw ?? '[]', true) ?? [];

                $userDept = auth()->user()->user_dept;

                if (!empty($finalActionOffices) && !$this->isFinalActionOfficeSelectionValid($referredOffices, $finalActionOffices, $userDept)) {
                    DB::rollBack();
                    return response()->json([
                        'message' => 'Invalid routing selection.',
                        'error' => 'The selected Final Action Office is not permitted for your assigned department/referral.'
                    ], 403);
                }

                // --- UPDATE MAIN DOCUMENT ---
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

                if (!empty($updateData)) {
                    $document->update($updateData);
                }

                // --- OARD ---
                $oardData = $request->only([
                    'date_received_by_oard',
                    'time_received_by_oard',
                    'final_action_office',
                    'ard_instructions'
                ]);
                if (!empty($oardData)) {
                    $document->oard()->updateOrCreate(
                        ['fk_incoming_initial_id' => $document->incoming_initial_id],
                        $oardData
                    );
                }

                // --- FINAL ACTION STATUS WITH OFFICE_NAME TRACKING ---
                $finalActionStatusData = $request->only([
                    'date_received_by_final_action_office',
                    'time_received_by_final_action_office',
                    'no_compliance',
                    'instructions_for_final_action',
                    'document_type'
                ]);

                // ✅ INSERT/UPDATE HISTORY WITH OFFICE NAME
                if (!empty(array_filter($finalActionStatusData))) {
                    $userOffice = auth()->user()->user_dept;

                    // Check if this office already has a history entry
                    $existingHistory = IncomingDocumentFinalActionHistory::where('fk_incoming_initial_id', $document->incoming_initial_id)
                        ->where('office_name', $userOffice)
                        ->first();

                    $historyData = array_merge($finalActionStatusData, [
                        'fk_incoming_initial_id' => $document->incoming_initial_id,
                        'office_name' => $userOffice,
                    ]);

                    if ($existingHistory) {
                        // Update existing entry for this office
                        $existingHistory->update($historyData);
                    } else {
                        // Create new entry for this office
                        IncomingDocumentFinalActionHistory::create($historyData);
                    }
                }

                // Update the single Final Action record (for compatibility)
                if (!empty($finalActionStatusData)) {
                    $document->finalAction()->updateOrCreate(
                        ['fk_incoming_initial_id' => $document->incoming_initial_id],
                        $finalActionStatusData
                    );
                }

                // --- REROUTED ---
                $reroutedData = $request->only([
                    'date_rerouted',
                    'time_rerouted',
                    'office_rerouted',
                    'date_received_by_rerouted_office',
                    'time_received_by_rerouted_office'
                ]);
                if (!empty($reroutedData)) {
                    $document->rerouted()->updateOrCreate(
                        ['fk_incoming_initial_id' => $document->incoming_initial_id],
                        $reroutedData
                    );
                }

                // --- DOCUMENT APPROVAL ---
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
                if (!empty($documentApprovalData)) {
                    $document->documentApproval()->updateOrCreate(
                        ['fk_incoming_initial_id' => $document->incoming_initial_id],
                        $documentApprovalData
                    );
                }

               $uploadingData = $request->only([
                'date_released',
                'mode_of_release',
            ]);
            
            $path = null;
            $fileUploaded = false;
            if ($request->hasFile('final_action_document')) {
                $file = $request->file('final_action_document');
                $filename = time() . '_' . $file->getClientOriginalName();
                $path = $file->storeAs('final_action_documents', $filename, 'public');
                $fileUploaded = true;
            }
            
            if ($path) {
                $uploadingData['final_action_document'] = $path;
            }

            $userOffice = auth()->user()->user_dept;
            $userOfficeUpper = Str::upper($userOffice);

            // Determine if the user is authorized to perform this upload
            $finalOfficesRaw = $document->oard->final_action_office ?? '[]';
            $finalOffices = array_map('strtoupper', json_decode($finalOfficesRaw, true) ?? []);
            $isOriginalFinalActionDesk = in_array($userOfficeUpper, $finalOffices);

            $reroutedOfficesRaw = $document->rerouted?->office_rerouted ?? '[]';
            $reroutedOffices = array_map('strtoupper', json_decode($reroutedOfficesRaw, true) ?? []);
            $isReroutedDesk = in_array($userOfficeUpper, $reroutedOffices);

            $isAuthorizedUploadDesk = $isOriginalFinalActionDesk || $isReroutedDesk;

            // Check if any upload-related field was submitted
            $isUploading = $fileUploaded || !empty($uploadingData['date_released']) || !empty($uploadingData['mode_of_release']);
            
            if ($isAuthorizedUploadDesk && $isUploading) {

                // Find existing upload history for this specific office to update it, otherwise create a new one
                $existingUploadHistory = IncomingDocumentUploadingOfFinalActionHistory::where('fk_incoming_initial_id', $document->incoming_initial_id)
                    ->where('office_name', $userOffice)
                    ->first();

                // Prepare the data for the specific office's upload history
                $historyUploadData = array_merge($uploadingData, [
                    'fk_incoming_initial_id' => $document->incoming_initial_id,
                    'office_name' => $userOffice,
                ]);

                // Ensure final_action_document is only overwritten if a new file was uploaded
                if (!$path && $existingUploadHistory) {
                    // Keep the old path if no new file was uploaded and an old record exists
                    $historyUploadData['final_action_document'] = $existingUploadHistory->final_action_document;
                } elseif (!$path) {
                    // Explicitly set to null if no file was ever uploaded and none is being uploaded now
                    $historyUploadData['final_action_document'] = null;
                }
                
                // Handle mode_of_release which comes in as JSON string/array from frontend
                if (isset($historyUploadData['mode_of_release']) && is_array($historyUploadData['mode_of_release'])) {
                    $historyUploadData['mode_of_release'] = json_encode($historyUploadData['mode_of_release']);
                }

                if ($existingUploadHistory) {
                    $existingUploadHistory->update($historyUploadData);
                } else {
                    IncomingDocumentUploadingOfFinalActionHistory::create($historyUploadData);
                }
                
                // OPTIONAL: Also update the singular record for display/backwards compatibility. 
                // This single record will contain the *last* office's submission.
                $document->uploadingOfFinalAction()->updateOrCreate(
                    ['fk_incoming_initial_id' => $document->incoming_initial_id],
                    $historyUploadData // Use the same data, including the path
                );
            } elseif ($isUploading) {
                // Log an unauthorized upload attempt if necessary
                Log::warning("Unauthorized upload attempt by User: " . auth()->user()->user_dept, ['document_id' => $id]);
            }
            // ----------------------------------------------------------------------
            // END MODIFIED UPLOADING OF FINAL ACTION HISTORY LOGIC
            // ----------------------------------------------------------------------
            
            // ... (rest of the try block) ...
            
            DB::commit();

            // Reload with relationships
            $document->load(['oard', 'finalAction', 'rerouted', 'documentApproval', 'uploadingOfFinalAction', 'finalActionHistory', 'uploadingOfFinalActionHistory']); // Include new relation

                // Add current_office field
                $document->current_office = null;
                if (!empty($document->rerouted) && !empty($document->rerouted->office_rerouted)) {
                    $document->current_office = $document->rerouted->office_rerouted;
                } elseif (!empty($document->oard) && !empty($document->oard->final_action_office)) {
                    $document->current_office = $document->oard->final_action_office;
                } elseif (!empty($document->referred_office)) {
                    $document->current_office = $document->referred_office;
                }

                // Log the update
                Logs::create([
                    'user_id' => auth()->id(),
                    'action' => 'Updated document with ID: ' . $document->incoming_initial_id . ' and Document No: ' . $document->document_no,
                    'action_author' => auth()->user()->name ?? 'System',
                ]);

                return response()->json([
                    'message' => 'Document updated successfully',
                    'document' => $document
                ], 200);
            } catch (\Exception $e) {
                DB::rollBack();
                Log::error("Document update error: " . $e->getMessage());
                return response()->json([
                    'message' => 'Error updating document',
                    'error' => $e->getMessage()
                ], 500);
            }
        } catch (\Exception $e) {
            return response()->json(['message' => 'Document not found.', 'error' => $e->getMessage()], 404);
        }
    }

    /**
     * Store new incoming document
     */
    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'receivingOffice' => 'required|string',
            'documentNo' => 'required|string|unique:pgsql_third.tbl_incoming_documents_initial,document_no',
            'dateReceived' => 'nullable|date',
            'timeReceived' => 'nullable|string',
            'documentDeadline' => 'nullable|date',
            'artaDeadline' => 'nullable|string',
            'documentClassification' => 'nullable|string',
            'subject' => 'required|string',
            'senderName' => 'required|string',
            'originalDocument' => 'required|file|mimes:pdf,doc,docx|max:10240',
            'dateReceivedByOredOrHea' => 'nullable|date',  // Match frontend field name
            'timeReceivedByOredOrHea' => 'nullable|string', // Match frontend field name
            'remarksFromOredOrHea' => 'nullable|string',
            'referredTo' => 'nullable|json',
            'date_released_to_bureaus' => 'nullable|date',
            'time_released_to_bureaus' => 'nullable|string',
            'redInstructions' => 'nullable|json',
            'redInstructionsRemark' => 'nullable|string',  // Match frontend field name
        ]);


        try {
            DB::beginTransaction();

            // File upload
            $originalDocumentPath = null;
            if ($request->hasFile('originalDocument')) {
                $file = $request->file('originalDocument');
                $filename = time() . '_' . $file->getClientOriginalName();
                $path = $file->storeAs('original_documents', $filename, 'public');
                $originalDocumentPath = $path;
            }

            // Main Document
            $document = IncomingDocumentInitial::create([
                'receiving_office' => $validatedData['receivingOffice'],
                'document_no' => $validatedData['documentNo'],
                'date_received' => $validatedData['dateReceived'],
                'time_received' => $validatedData['timeReceived'],
                'document_deadline' => $request->input('documentDeadline'),
                'arta_deadline' => $validatedData['artaDeadline'],
                'document_classification' => $validatedData['documentClassification'],
                'date_received_by_ored_or_hea' => $request->input('dateReceivedByOredOrHea'),  // Updated
                'time_received_by_ored_or_hea' => $request->input('timeReceivedByOredOrHea'),  // Updated
                'subject' => $validatedData['subject'],
                'name_of_sender_and_address_or_office' => $validatedData['senderName'],
                'original_document' => $originalDocumentPath,
                'remarks_from_ored_or_hea' => $request->input('remarksFromOredOrHea'),
                'referred_office' => $request->input('referredTo'),
                'date_released_to_bureaus' => $request->input('date_released_to_bureaus'),
                'time_released_to_bureaus' => $request->input('time_released_to_bureaus'),
                'red_instructions_type' => $request->input('redInstructions'),
                'red_instructions_remarks' => $request->input('redInstructionsRemark'),  // Updated
            ]);

            // Relationships
            if ($request->filled('oard')) {
                $document->oard()->create($request->input('oard'));
            }

            if ($request->filled('finalAction')) {
                $finalActionData = $request->input('finalAction');
                $document->finalAction()->create($finalActionData);

                // ✅ LOG TO HISTORY WITH OFFICE NAME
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

            // Add computed field
            $document->load(['oard', 'finalAction', 'rerouted', 'documentApproval', 'uploadingOfFinalAction', 'finalActionHistory']);
            $document->current_office = null;
            if (!empty($document->rerouted) && !empty($document->rerouted->office_rerouted)) {
                $document->current_office = $document->rerouted->office_rerouted;
            } elseif (!empty($document->oard) && !empty($document->oard->final_action_office)) {
                $document->current_office = $document->oard->final_action_office;
            } elseif (!empty($document->referred_office)) {
                $document->current_office = $document->referred_office;
            }

            // Log the creation
            Logs::create([
                'user_id' => auth()->id(),
                'action' => 'Created new document with ID: ' . $document->incoming_initial_id . ' and Document No: ' . $document->document_no,
                'action_author' => auth()->user()->name ?? 'System',
            ]);

            return response()->json([
                'message' => 'Document created successfully',
                'document' => $document
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Error creating document',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
