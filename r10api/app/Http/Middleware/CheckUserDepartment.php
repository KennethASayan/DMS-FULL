<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\DMS\IncomingDocumentInitial;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class CheckUserDepartment
{
    // Common fields that all users can access and edit (e.g., initial logging)
    private $commonFields = [
        'receivingOffice',
        'documentNo',
        'dateReceived',
        'timeReceived',
        'documentDeadline',
        'artaDeadline',
        'documentClassification',
        'subject',
        'senderName',
        'originalDocument',
    ];

    // FIELDS RESTRICTED TO ORED (Referral and RED Instructions)
    private $oredFields = [
        // Frontend field names
        'dateReceivedByOredOrHea',
        'timeReceivedByOredOrHea',
        'remarksFromOredOrHea',
        'referredTo',
        'dateTimeReleasedToBureaus',
        'dateTimeReleasedToBureausTime',
        'redInstructions',
        'redInstructionsRemark',

        // Backend field names
        'date_received_by_ored_or_hea',
        'time_received_by_ored_or_hea',
        'remarks_from_ored_or_hea',
        'referred_office',
        'date_released_to_bureaus',
        'time_released_to_bureaus',
        'red_instructions_type',
        'red_instructions_remarks',
    ];

    // FIELDS RESTRICTED TO ACTION OFFICES (ARD MS / ARD TS)
    private $actionOfficeFields = [
        // OARD & ARD Instructions
        'dateTimeReceivedByOard',
        'dateTimeReceivedByOardTime',
        'finalActionOffice',
        'ardInstructions',
        'date_received_by_oard',
        'time_received_by_oard',
        'final_action_office',
        'ard_instructions',

        // Final Action & Document Type
        'dateTimeReceivedByFinalAction',
        'dateTimeReceivedByFinalActionTime',
        'noComplianceRequired',
        'instructionsForFinalAction',
        'instructionType',
        'date_received_by_final_action_office',
        'no_compliance',
        'instructions_for_final_action',
        'document_type',

        // Rerouted fields
        'dateTimeDocumentRerouted',
        'dateTimeDocumentReroutedTime',
        'reRoutedTo',
        'dateTimeReceivedByReroutedOffice',
        'dateTimeReceivedByReroutedOfficeTime',
        'date_rerouted',
        'time_rerouted',
        'office_rerouted',
        'date_received_by_rerouted_office',
        'time_received_by_rerouted_office',

        // Uploading Final Action fields
        'date_released',
        'mode_of_release',
        'final_action_document',
    ];

    // OARD APPROVAL FIELDS (ARD MS/TS can edit these)
    private $oardApprovalFields = [
        'dateTimeReceivedByOardApproval',
        'timeReceivedByOardApproval',
        'oardDateReturnedForRevision',
        'dateReceivedByOardAfterRevision',
        'date_received_by_oard_approval',
        'time_received_by_oard_approval',
        'oard_date_returned_to_action_office_for_revision',
        'date_received_by_oard_after_revision',
    ];

    // ORED APPROVAL FIELDS (ORED can edit these)
    private $oredApprovalFields = [
        'dateTimeReceivedByOred',
        'timeReceivedByOred',
        'oredDateReturnedForRevision',
        'dateReceivedByOredAfterRevision',
        'dateTimeReleasedToActionOffice',
        'timeReleasedToActionOffice',
        'date_received_by_ored',
        'time_received_by_ored',
        'ored_date_returned_to_action_office_for_revision',
        'date_received_by_ored_after_revision',
        'date_released_to_action_office',
        'time_released_to_action_office',
    ];

    // Fields that the FINAL ACTION DESK is explicitly allowed to edit (Final Action Completion + Rerouting)
    private $finalActionCompletionFields = [
        // Final Action Completion Fields
        'dateTimeReceivedByFinalAction',
        'dateTimeReceivedByFinalActionTime',
        'noComplianceRequired',
        'instructionsForFinalAction',
        'instructionType',
        'date_received_by_final_action_office',
        'no_compliance',
        'instructions_for_final_action',
        'document_type',

        // Final Upload Fields
        'uploadingFinalAction',
        'date_released',
        'mode_of_release',
        'final_action_document',

        // REROUTING FIELDS
        'dateTimeDocumentRerouted',
        'dateTimeDocumentReroutedTime',
        'reRoutedTo',
        'dateTimeReceivedByReroutedOffice',
        'dateTimeReceivedByReroutedOfficeTime',
        'date_rerouted',
        'time_rerouted',
        'office_rerouted',
        'date_received_by_rerouted_office',
        'time_received_by_rerouted_office',
    ];

    // Combining all restricted fields for simple filtering.
    private $allRestrictedFields;

    // Departments authorized to create new documents
    private $authorizedCreators = ['ORED', 'RECORDS UNIT'];
    private $ardBypassOffices = ['RSCIG'];


    public function __construct()
    {
        // Initialize the master list of all restricted fields (excluding approval fields which have separate control)
        $this->allRestrictedFields = array_merge($this->oredFields, $this->actionOfficeFields);
    }

    // ARD office definitions
    private $ardMsOffices = ['Admin Division', 'Finance Division', 'Legal Division', 'PMD', 'RSCIG'];
    private $ardTsOffices = ['CDD', 'ED', 'LPDD', 'SMD', 'OARDTS-Task Force'];

    private function validateFinalActionOfficeSelection(Request $request, string $userDept): bool
    {
        // Get the document to check what's already saved
        $documentId = $request->route('id');
        $document = IncomingDocumentInitial::with('oard')->find($documentId);

        if (!$document) {
            return false;
        }

        $finalActionOffices = $request->get('final_action_office', []);
        if (is_string($finalActionOffices)) {
            $finalActionOffices = json_decode($finalActionOffices, true) ?? [];
        }

        $existingOffices = [];
        if ($document->oard && $document->oard->final_action_office) {
            $existingOffices = json_decode($document->oard->final_action_office, true) ?? [];
        }

        $submittedOfficesUpper = array_map('strtoupper', $finalActionOffices);
        $existingOfficesUpper = array_map('strtoupper', $existingOffices);

        $newOfficesOnly = array_diff($submittedOfficesUpper, $existingOfficesUpper);

        $userDeptUpper = Str::upper($userDept);

        $ardMsOfficesUpper = array_map('strtoupper', $this->ardMsOffices);
        $ardTsOfficesUpper = array_map('strtoupper', $this->ardTsOffices);

        if ($userDeptUpper === 'ARD MS') {
            $userGroupOffices = $ardMsOfficesUpper;
        } elseif ($userDeptUpper === 'ARD TS') {
            $userGroupOffices = $ardTsOfficesUpper;
        } else {
            return empty($submittedOfficesUpper);
        }

        // ✅ Validate ONLY the new offices being added
        foreach ($newOfficesOnly as $office) {
            if (!in_array($office, $userGroupOffices)) {
                return false;
            }
        }

        return true;
    }

    public function handle(Request $request, Closure $next)
    {
        $user = auth()->user();
        if (!$user || !$user->user_dept) {
            return response()->json(['message' => 'Unauthorized: User department not found'], 403);
        }

        $userDept = Str::upper($user->user_dept);
        $isOred = $userDept === 'ORED';
        $isRecordsUnit = in_array($userDept, array_map('strtoupper', $this->authorizedCreators));
        $isActionOffice = in_array($userDept, ['ARD MS', 'ARD TS']);
        $isRscig = $userDept === 'RSCIG';

        // For GET/viewing requests, proceed
        if ($request->isMethod('get')) {
            return $next($request);
        }

        // 🎯 For POST/creating new documents - ONLY ORED and RECORDS UNIT
        if ($request->isMethod('post')) {
            // Authorization check: Only authorized creators can create documents
            if (!$isRecordsUnit) {
                Log::warning("Unauthorized document creation attempt by User: " . $user->name, [
                    'department' => $user->user_dept,
                    'user_id' => $user->id
                ]);

                return response()->json([
                    'message' => 'Unauthorized to create documents',
                    'error' => 'Only Records Unit and ORED can create new incoming documents.'
                ], 403);
            }

            $request->merge(['receivingOffice' => $user->user_dept]);

            // Start with the common fields for all authorized creators
            $allowedFields = $this->commonFields;

            // If the user is ORED, merge the ORED fields into the allowed list
            if ($isOred) {
                $allowedFields = array_merge($allowedFields, $this->oredFields);
            }

            // Filter the request payload to keep only the fields allowed for this user's role
            $data = $request->only($allowedFields);

            // Log successful creation attempt
            Log::info("Document creation initiated by User: " . $user->name, [
                'department' => $user->user_dept,
                'user_id' => $user->id,
                'allowed_fields' => count($allowedFields)
            ]);

            $request->replace($data);
            return $next($request);
        }

        // --- PUT/PATCH Logic (Updating documents) ---
        if ($request->isMethod('put') || $request->isMethod('patch')) {
            $documentId = $request->route('id');
            $document = IncomingDocumentInitial::with(['oard', 'rerouted'])->find($documentId);

            if (!$document) {
                return response()->json(['message' => 'Document not found'], 404);
            }

            // 🎯 Check if RSCIG bypass is active
            $referredOfficesRaw = $document->referred_office ?? '[]';
            $referredOffices = json_decode($referredOfficesRaw, true) ?? [];
            $referredOfficesUpper = array_map('strtoupper', $referredOffices);

            // --- MODIFIED RSCIG BYPASS LOGIC START ---
            // The frontend has relaxed the rule: RSCIG is authorized if referred, regardless of ARD MS/TS being checked.
            $isRscigBypass = in_array('RSCIG', $referredOfficesUpper);

            $isRscigBypassDesk = $isRscig && $isRscigBypass;
            // --- MODIFIED RSCIG BYPASS LOGIC END ---

            // Validate Final Action Office selection if present
            if ($request->has('final_action_office') && $isActionOffice) {
                if (!$this->validateFinalActionOfficeSelection($request, $user->user_dept)) {
                    return response()->json([
                        'message' => 'Invalid routing selection.',
                        'error' => 'The selected Final Action Office is not permitted for your assigned department/referral.'
                    ], 422);
                }
            }

            $docReceiver = Str::upper($document->receiving_office);
            $isOriginalReceiver = $docReceiver === $userDept;
            $fieldsToStrip = [];

            // Determine if the user is a designated FINAL ACTION DESK for THIS document
            $docFinalActionOfficeRaw = $document->oard->final_action_office ?? '[]';
            $docFinalActionOffice = json_decode($docFinalActionOfficeRaw, true);
            $isFinalActionDesk = in_array($userDept, array_map('strtoupper', $docFinalActionOffice ?? []));

            // Check if the user is the destination of the last reroute
            $isReroutedDesk = false;
            $reroutedOffice = $document->rerouted?->office_rerouted;
            if ($reroutedOffice) {
                $reroutedOffices = json_decode($reroutedOffice, true) ?? [];
                $isReroutedDesk = in_array($userDept, array_map('strtoupper', $reroutedOffices));
            }

            // Consolidated Authorization Check
            $isAuthorizedToEdit = $isOriginalReceiver || $isOred || $isActionOffice || $isFinalActionDesk || $isReroutedDesk || $isRscigBypassDesk;

            if ($isAuthorizedToEdit) {

                if ($isOred) {
                    // ORED can edit ORED fields, approval fields, and common fields (if original receiver)
                    $fieldsToStrip = array_merge(
                        $this->actionOfficeFields,
                        $this->oardApprovalFields
                    );
                    // If ORED is NOT the original receiver, strip the common fields.
                    if (!$isOriginalReceiver) {
                        $fieldsToStrip = array_merge($fieldsToStrip, $this->commonFields);
                    }
                } elseif ($isActionOffice) {
                    // ARD MS/TS can edit OARD fields, OARD approval, and common fields (if original receiver)
                    $fieldsToStrip = array_merge(
                        $this->oredFields,
                        $this->oredApprovalFields
                    );
                    // If ARD is NOT the original receiver, strip the common fields.
                    if (!$isOriginalReceiver) {
                        $fieldsToStrip = array_merge($fieldsToStrip, $this->commonFields);
                    }
                } elseif ($isRscigBypassDesk) {
                    // 🎯 RSCIG BYPASS: Allow Final Action Completion Fields (includes rerouting and upload)
                    // and Common Fields (if original receiver)

                    // 1. Start with ALL fields
                    $allDocumentFields = array_merge(
                        $this->commonFields,
                        $this->allRestrictedFields,
                        $this->oardApprovalFields,
                        $this->oredApprovalFields
                    );

                    // 2. Define allowed fields (Common + Final Action)
                    $rscigAllowedFields = $this->finalActionCompletionFields;

                    if ($isOriginalReceiver) {
                        $rscigAllowedFields = array_merge($rscigAllowedFields, $this->commonFields);
                    }

                    // 3. Strip everything that is NOT in the allowed list
                    $fieldsToStrip = array_diff($allDocumentFields, $rscigAllowedFields);
                } elseif ($isFinalActionDesk || $isReroutedDesk) {
                    // Final Action Desk (SMD, Admin Division, etc., if routed here)
                    // Strip EVERYTHING except the Final Action Completion fields.
                    $fieldsToStrip = array_diff(
                        array_merge($this->allRestrictedFields, $this->commonFields, $this->oardApprovalFields, $this->oredApprovalFields),
                        $this->finalActionCompletionFields
                    );
                } elseif ($isOriginalReceiver) {
                    $fieldsToStrip = array_merge(
                        $this->allRestrictedFields,
                        $this->oardApprovalFields,
                        $this->oredApprovalFields
                    );
                }
            } else {
                // User is not the original receiver and is not assigned to the workflow.
                Log::warning("Unauthorized document edit attempt by User: " . $user->name, [
                    'department' => $user->user_dept,
                    'document_id' => $documentId,
                    'document_receiver' => $document->receiving_office
                ]);

                return response()->json([
                    'message' => 'You can only edit documents that are currently assigned to your department or initially received by your department.'
                ], 403);
            }

            // Filter the request payload
            $data = $request->except($fieldsToStrip);

            // Log unauthorized access attempts
            $attemptedRestrictedFields = array_intersect(
                array_keys($request->all()),
                $fieldsToStrip
            );

            if (!empty($attemptedRestrictedFields)) {
                Log::warning("Unauthorized attempt to modify restricted fields by User: " . $user->name, [
                    'department' => $user->user_dept,
                    'document_id' => $documentId,
                    'stripped_fields' => $attemptedRestrictedFields
                ]);
            }

            // Replace the request payload with only allowed fields
            $request->replace($data);
        }

        return $next($request);
    }
}
