<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\DMS\IncomingDocumentInitial;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class CheckUserDepartment
{

    // private $restrictedOffices = [
    //     'ADMIN DIVISION',
    //     'FINANCE DIVISION',
    //     'LEGAL DIVISION',
    //     'PMD',
    //     'RSCIG',
    //     'CDD',
    //     'LPDD',
    //     'SMD',
    //     'ARDTS-TASK FORCE',
    //     'ARD MS',
    //     'ARD TS',
    //     'RECORDS UNIT',
    //     'RICT',
    //     'SYSTEM ADMIN'
    // ];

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

    public function __construct()
    {
        // Initialize the master list of all restricted fields (excluding approval fields which have separate control)
        $this->allRestrictedFields = array_merge($this->oredFields, $this->actionOfficeFields);
    }

    public function handle(Request $request, Closure $next)
    {
        $user = auth()->user();

        if (!$user || !$user->user_dept) {
            return response()->json([
                'message' => 'Unauthorized: User department not found'
            ], 403);
        }

        $userDept = Str::upper($user->user_dept);
        $isOred = $userDept === 'ORED';
        $isActionOffice = in_array($userDept, ['ARD MS', 'ARD TS']);

        // For GET/viewing requests, proceed
        if ($request->isMethod('get')) {
            return $next($request);
        }

        // For POST/creating new documents
        if ($request->isMethod('post')) {
            $request->merge(['receivingOffice' => $user->user_dept]);

            // For creation, only ORED is allowed to set referral fields.
            $allowedFields = array_merge($this->commonFields, $this->oredFields);
            $data = $request->only($allowedFields);
            $request->replace($data);
            return $next($request);
        }

        // --- PUT/PATCH Logic (Updating documents) ---
        if ($request->isMethod('put') || $request->isMethod('patch')) {
            $documentId = $request->route('id');
            $document = IncomingDocumentInitial::with('rerouted')->find($documentId);

            if (!$document) {
                return response()->json(['message' => 'Document not found'], 404);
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
            $isAuthorizedWorkflowUser = $isOred || $isActionOffice || $isFinalActionDesk || $isReroutedDesk;

            if ($isAuthorizedWorkflowUser) {

                if ($isOred) {
                    // ORED can edit: ORED fields + ORED approval fields + common (if original receiver)
                    // Strip: Action Office fields + OARD approval fields
                    $fieldsToStrip = array_merge(
                        $this->actionOfficeFields,
                        $this->oardApprovalFields  // ✅ ORED CANNOT edit OARD approval section
                    );

                    if (!$isOriginalReceiver) {
                        $fieldsToStrip = array_merge($fieldsToStrip, $this->commonFields);
                    }
                } elseif ($isActionOffice) {
                    // Action Office can edit: Action Office fields + OARD approval fields + common (if original receiver)
                    // Strip: ORED fields + ORED approval fields
                    $fieldsToStrip = array_merge(
                        $this->oredFields,
                        $this->oredApprovalFields  // ✅ ACTION OFFICE CANNOT edit ORED approval section
                    );

                    if (!$isOriginalReceiver) {
                        $fieldsToStrip = array_merge($fieldsToStrip, $this->commonFields);
                    }
                } elseif ($isFinalActionDesk || $isReroutedDesk) {
                    $fieldsToStrip = array_merge(
                        $this->allRestrictedFields,
                        $this->commonFields,
                        $this->oardApprovalFields,
                        $this->oredApprovalFields
                    );

                    // Exempt Final Action fields
                    $fieldsToStrip = array_diff($fieldsToStrip, $this->finalActionCompletionFields); // <--- Problematic line!


                } elseif ($isOriginalReceiver) {
                    // Original receiver (not ORED/Action Office/Final Action)
                    // Can only edit common fields
                    $fieldsToStrip = array_merge(
                        $this->allRestrictedFields,
                        $this->oardApprovalFields,
                        $this->oredApprovalFields
                    );
                }
            } else {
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
                Log::warning("Unauthorized attempt to include restricted fields by User: " . $user->name, [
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
