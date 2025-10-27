<!DOCTYPE html>
<html>

<head>
    <title>Document Monitoring System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 10px;
            line-height: 1.2;
            margin: 0;
            padding: 10px;
            margin-top: 20px;
        }

        .header-table {
            width: 100%;
            margin-bottom: 15px;
            border-bottom: 2px solid #000;
            padding-bottom: 8px;

        }

        .logo-cell {
            width: 80px;
            vertical-align: top;
            text-align: center;
            padding: 5px;
        }

        .denr-logo {
            width: 70px;
            height: 70px;
            border-radius: 50%;
        }

        .title-cell {
            width: 140px;
            vertical-align: top;
            padding-left: 10px;
        }

        .document-title {
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
            line-height: 1.1;
            margin-top: 15px;
        }

        .info-cell {
            vertical-align: top;
            padding-left: 15px;
        }

        .info-table {
            width: 100%;
            font-size: 9px;

        }

        .info-table td {
            padding: 2px 5px;
            vertical-align: top;
        }

        .info-label {
            font-weight: bold;
            text-align: left;
            width: 100px;
        }

        .info-value {
            width: 120px;
            border-bottom: 1px solid #000;
            min-height: 12px;
        }

        /* Main sections with proper spacing */
        .content-section {
            width: 100%;
            margin-bottom: 10px;


        }

        .content-section td {
            border: 1px solid #000;
            padding: 8px;
            vertical-align: top;
        }

        .two-column {
            width: 100%;
            margin-bottom: 15px;
            height:30px;

        }

        .two-column td {
            width: 50%;
            border: 1px solid #000;
            padding: 8px;
            vertical-align: top;
        }

        .three-column {
            width: 100%;
            margin-bottom: 15px;


        }

        .three-column td {
            width: 33.33%;
            border: 1px solid #000;
            padding: 8px;
            vertical-align: top;
        }

        .section-header {
            font-weight: bold;
            text-transform: uppercase;
            font-size: 10px;
            margin-bottom: 5px;
            padding-bottom: 2px;
        }

        /* PDF-Compatible checkbox layouts using tables */
        .checkbox-grid {
            width: 100%;

            margin-top: 5px;
        }

        .checkbox-grid td {
            width: 50%;
            padding: 2px 0;
            vertical-align: top;
            border: none;
        }

        .checkbox-grid-3col td {
            width: 33.33%;
            border: none;
        }

        .checkbox-item {
            font-size: 8px;
            margin: 2px 0;
            display: block;
            line-height: 1.3;
        }

        .checkbox-item input[type="checkbox"] {
            width: 10px;
            height: 10px;
            margin-right: 5px;
            vertical-align: middle;
            margin-bottom: 5px;
        }

        /* Final action section */
        .final-action-section {
            width: 100%;

        }

        .final-action-section td {
            width: 33.33%;
            padding: 2px 3px;
            vertical-align: top;
            border: none;
        }

        .final-action-item {
            font-size: 8px;
            margin: 2px 0;
            display: block;
            line-height: 1.2;
            margin-bottom: 10px;
        }

        .final-action-item input[type="checkbox"] {
            width: 8px;
            height: 8px;
            vertical-align: middle;
            margin-right: 7px;
            margin-bottom: 8px;
        }

        /* Route grid - FIXED for proper 3-column layout */
        .route-grid {
            width: 100%;

            margin-top: 5px;
        }

        .route-grid td {
            width: 33.33%;
            padding: 2px 3px;
            vertical-align: top;
            border: none;
        }

        .route-item {
            font-size: 8px;
            margin: 2px 0;
            display: block;
            line-height: 1.2;


        }

        .route-item input[type="checkbox"] {
            width: 8px;
            height: 8px;
            margin-right: 7px;
            margin-bottom: 8px;
            vertical-align: middle;
        }

        /* Instructions grid - UPDATED FOR ROW LAYOUT */
        .instructions-grid {
            width: 100%;

        }

        .instructions-grid td {
            width: 50%;
            padding: 2px 0;
            vertical-align: top;
            border: none;

        }

        .instructions-item {
            font-size: 8px;
            margin: 2px 0;
            display: block;
            line-height: 1.2;



        }

        .instructions-item input[type="checkbox"] {
            width: 8px;
            height: 8px;
            vertical-align: middle;
            margin-right: 7px;
            margin-bottom: 7px;
        }

        /* Grid container for date sections */
        .grid-container {
            width: 100%;
            margin-bottom: 15px;


        }

        .grid-item {
            width: 50%;
            padding: 10px;
            text-align: center;
            border: 1px solid #000;
            vertical-align: top;

        }

        /* Bottom section */
        .bottom-section {
            width: 100%;
            margin-bottom: 15px;


        }

        .route-cell {
            width: 60%;
            border: 1px solid #000;
            padding: 10px;
            vertical-align: top;

        }

        .upload-cell {
            width: 40%;
            border: 1px solid #000;
            padding: 10px;
            vertical-align: top;
        }

        .route-line {
            font-size: 9px;
            margin: 6px 0;
            padding: 2px 0;
            border-bottom: 1px dotted #ccc;
            line-height: 1.3;
        }

        .route-line:last-child {
            border-bottom: none;
        }

        /* Mode items */
        .mode-item {
            font-size: 8px;
            margin: 3px 0;
            display: block;
            line-height: 1.2;

        }

        .mode-item input[type="checkbox"] {
            width: 8px;
            height: 8px;
            margin-right: 7px;
            margin-bottom: 7px;
            vertical-align: middle;

        }

        .center-content {
            text-align: center;
            font-weight: bold;
        }

        /* Page break settings */
        @page {
            size: legal portrait;
            margin: 8mm;
        }

        @media print {
            body {
                padding: 3mm;
            }
        }
    </style>
</head>

<body>
    <!-- Header Section -->
    <table class="header-table">
        <tr>
            <td class="logo-cell">
                <img src="{{ public_path('images/DENRLOGO.png') }}" alt="DENR Logo" class="denr-logo">
            </td>
            <td class="title-cell">
                <div class="document-title">
                    DOCUMENT<br>
                    MONITORING<br>
                    SYSTEM v4
                </div>
            </td>
            <td class="info-cell">
                <table class="info-table">
                    <tr>
                        <td class="info-label" style="font-size:12px;">Receiving Office:</td>
                        <td class="info-value" style="font-size:10px;">{{ $document->receiving_office ?? '' }}</td>
                        <td class="info-label" style="font-size:12px;">Received By:</td>
                        <td class="info-value" style="font-size:10px;">{{ $document->received_by_name ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                        <td class="info-label" style="font-size:12px;">Date Received:</td>
                        <td class="info-value" style="font-size:10px;">
                            {{ $document->date_received ? date('F j, Y', strtotime($document->date_received)) : '' }}
                        </td>
                        <td class="info-label" style="font-size:12px;">Time Received:</td>
                        <td class="info-value" style="font-size:10px;">
                            {{ $document->time_received ? date('g:i A', strtotime($document->time_received)) : 'N/A' }}
                        </td>
                    </tr>
                    <tr>
                        <td class="info-label" style="font-size:12px;">Document Deadline:</td>
                        <td class="info-value" style="font-size:10px;">
                            {{ $document->document_deadline ? date('F j, Y', strtotime($document->document_deadline)) : 'Not Applicable' }}
                        </td>
                        <td class="info-label" style="font-size:12px;">ARTA Deadline:</td>
                        <td class="info-value" style="font-size:10px;">{{ $document->arta_deadline ?? 'Not Applicable' }}</td>
                    </tr>
                    <tr>
                        <td class="info-label" style="font-size:12px;">Original Document:</td>
                        <td class="info-value" style="font-size:10px;">
                            @if($document->original_document)
                                documentoriginal.pdf
                            @else
                                No Document
                            @endif
                        </td>
                        <td class="info-label" style="font-size:12px;">Document No:</td>
                        <td class="info-value" style="font-size:10px;">{{ $document->document_no ?? '' }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <!-- Subject and Sender Section -->
    <table class="two-column">
        <tr>
            <td>
                <div style="height: 120px;">
                <div class="section-header">Subject:</div>
                <div style="font-size: 8px; text-transform: uppercase;">{{ $document->subject ?? '' }}</div>
                </div>
            </td>
            <td>
                <div class="section-header">Name of Sender and Address/Office:</div>
                <div style="font-size: 9px; text-transform: uppercase;">
                    {{ $document->name_of_sender_and_address_or_office ?? '' }}
                </div>
            </td>
        </tr>
    </table>

    <!-- ORED Receipt Section -->
    <table class="content-section">
        <tr>
            <td class="center-content">
                <div class="section-header">Date and Time Received by ORED:</div>
                <div>
                    {{ $document->date_received_by_ored_or_hea ? date('F j, Y', strtotime($document->date_received_by_ored_or_hea)) : '' }}
                    {{ $document->time_received_by_ored_or_hea ? date('g:i A', strtotime($document->time_received_by_ored_or_hea)) : '' }}
                </div>
            </td>
        </tr>
    </table>

    <!-- Three Column Section with Checkboxes -->
    <table class="three-column">
        <tr>
            <td>
                <div class="section-header">Remarks from the ORED/HEA:</div>
                <div style="font-size: 9px; text-transform: uppercase;">{{ $document->remarks_from_ored_or_hea ?? '' }}
                </div>
            </td>
            <td>
                <div class="section-header">Referred to:</div>
                <?php
$referredOffices = [];
if ($document->referred_office) {
    $officeData = $document->referred_office;

    // Handle different data formats
    if (is_string($officeData)) {
        // Try to decode JSON first
        $decoded = json_decode($officeData, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            $referredOffices = $decoded;
        } else {
            // If not JSON, treat as comma-separated string or single value
            $referredOffices = array_map('trim', explode(',', $officeData));
        }
    } elseif (is_array($officeData)) {
        $referredOffices = $officeData;
    }

    // Remove empty values and ensure array
    $referredOffices = array_filter($referredOffices, function ($value) {
        return !empty(trim($value));
    });
}
                ?>
                <table class="checkbox-grid">
                    <tr>
                        <td>
                            <div class="checkbox-item">
                                <input type="checkbox" {{ in_array('ARD MS', $referredOffices) ? 'checked' : '' }}> ARD
                                MS
                            </div>
                        </td>
                        <td>
                            <div class="checkbox-item">
                                <input type="checkbox" {{ in_array('ARD TS', $referredOffices) ? 'checked' : '' }}> ARD
                                TS
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <div class="checkbox-item">
                                <input type="checkbox" {{ in_array('MGB', $referredOffices) ? 'checked' : '' }}> MGB
                            </div>
                        </td>
                        <td>
                            <div class="checkbox-item">
                                <input type="checkbox" {{ in_array('EMB', $referredOffices) ? 'checked' : '' }}> EMB
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
            <td>
                <div class="section-header">RED's Instructions:</div>
                <?php
$redInstructions = [];
if ($document->red_instructions_type) {
    $instructionData = $document->red_instructions_type;

    // Handle different data formats
    if (is_string($instructionData)) {
        // Try to decode JSON first
        $decoded = json_decode($instructionData, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            $redInstructions = $decoded;
        } else {
            // If not JSON, treat as comma-separated string or single value
            $redInstructions = array_map('trim', explode(',', $instructionData));
        }
    } elseif (is_array($instructionData)) {
        $redInstructions = $instructionData;
    }

    // Remove empty values and ensure array
    $redInstructions = array_filter($redInstructions, function ($value) {
        return !empty(trim($value));
    });
}
                ?>
                <table class="checkbox-grid">
                    <tr>
                        <td>
                            <div class="checkbox-item">
                                <input type="checkbox" {{ in_array('For Dissemination', $redInstructions) ? 'checked' : '' }}> For Dissemination
                            </div>
                        </td>
                        <td>
                            <div class="checkbox-item">
                                <input type="checkbox" {{ in_array('For Compliance', $redInstructions) ? 'checked' : '' }}> For Compliance
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <div class="checkbox-item">
                                <input type="checkbox" {{ in_array('For Discussion', $redInstructions) ? 'checked' : '' }}> For Discussion
                            </div>
                        </td>
                        <td>
                            <div class="checkbox-item">
                                <input type="checkbox" {{ in_array('For Appropriate Action', $redInstructions) ? 'checked' : '' }}> For Appropriate Action
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="2">
                            <div class="checkbox-item">
                                <input type="checkbox" {{ in_array('For Record/File/Reference', $redInstructions) ? 'checked' : '' }}> For Record/File/Reference
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="2">
                            <div class="checkbox-item">
                                <input type="checkbox" {{ in_array('For Review/Evaluation/Recommendation', $redInstructions) ? 'checked' : '' }}> For Review/Evaluation/Recommendation
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <!-- Date Release and Receipt Grid -->
    <table class="grid-container">
        <tr>
            <td class="grid-item">
                <div class="section-header">Date and Time Released to Bureaus:</div>
                <div>
                    {{ $document->date_released_to_bureaus ? date('F j, Y', strtotime($document->date_released_to_bureaus)) : '' }}
                    {{ $document->time_released_to_bureaus ? date('g:i A', strtotime($document->time_released_to_bureaus)) : '' }}
                </div>
            </td>
            <td class="grid-item">
                <div class="section-header">Date and Time Received by OARD:</div>
                <div>
                    {{ $document->oard && $document->oard->date_received_by_oard ? date('F j, Y', strtotime($document->oard->date_received_by_oard)) : '' }}
                    {{ $document->oard && $document->oard->time_received_by_oard ? date('g:i A', strtotime($document->oard->time_received_by_oard)) : '' }}
                </div>
            </td>
        </tr>
    </table>

    <!-- Final Action and Instructions Section -->
    <table class="two-column">
        <tr>
            <td>
                <div class="section-header">Final Action Office:</div>
                <?php
$finalActionOffices = [];
if ($document->oard && $document->oard->final_action_office) {
    $officeData = $document->oard->final_action_office;

    // Handle different data formats
    if (is_string($officeData)) {
        // Try to decode JSON first
        $decoded = json_decode($officeData, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            $finalActionOffices = $decoded;
        } else {
            // If not JSON, treat as comma-separated string or single value
            $finalActionOffices = array_map('trim', explode(',', $officeData));
        }
    } elseif (is_array($officeData)) {
        $finalActionOffices = $officeData;
    }

    // Remove empty values and ensure array
    $finalActionOffices = array_filter($finalActionOffices, function ($value) {
        return !empty(trim($value));
    });
}
                ?>
                <table class="final-action-section">
                    <tr>
                        <td>
                            <div class="final-action-item">
                                <input type="checkbox" {{ in_array('Admin Division', $finalActionOffices) ? 'checked' : '' }}> Admin Division
                            </div>
                        </td>
                        <td>
                            <div class="final-action-item">
                                <input type="checkbox" {{ in_array('Finance Division', $finalActionOffices) ? 'checked' : '' }}> Finance Division
                            </div>
                        </td>
                        <td>
                            <div class="final-action-item">
                                <input type="checkbox" {{ in_array('Legal Division', $finalActionOffices) ? 'checked' : '' }}> Legal Division
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <div class="final-action-item">
                                <input type="checkbox" {{ in_array('FD', $finalActionOffices) ? 'checked' : '' }}> FD
                            </div>
                        </td>
                        <td>
                            <div class="final-action-item">
                                <input type="checkbox" {{ in_array('PMD', $finalActionOffices) ? 'checked' : '' }}> PMD
                            </div>
                        </td>
                        <td>
                            <div class="final-action-item">
                                <input type="checkbox" {{ in_array('RSCIG', $finalActionOffices) ? 'checked' : '' }}>
                                RSCIG
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <div class="final-action-item">
                                <input type="checkbox" {{ in_array('CDD', $finalActionOffices) ? 'checked' : '' }}> CDD
                            </div>
                        </td>
                        <td>
                            <div class="final-action-item">
                                <input type="checkbox" {{ in_array('ED', $finalActionOffices) ? 'checked' : '' }}> ED
                            </div>
                        </td>
                        <td>
                            <div class="final-action-item">
                                <input type="checkbox" {{ in_array('LPDD', $finalActionOffices) ? 'checked' : '' }}>
                                LPDD
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <div class="final-action-item">
                                <input type="checkbox" {{ in_array('SMD', $finalActionOffices) ? 'checked' : '' }}> SMD
                            </div>
                        </td>
                        <td colspan="2">
                            <div class="final-action-item">
                                <input type="checkbox" {{ in_array('OARDTS-Task Force', $finalActionOffices) ? 'checked' : '' }}> OARDTS-Task Force
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
            <td>
                <div class="section-header">Date and Time Received by Final Action Office:</div>
                <div style="font-size: 10px;">
                    {{ $document->finalAction && $document->finalAction->date_received_by_final_action_office ? date('F j, Y', strtotime($document->finalAction->date_received_by_final_action_office)) : '' }}
                    {{ $document->finalAction && $document->finalAction->time_received_by_final_action_office ? date('g:i A', strtotime($document->finalAction->time_received_by_final_action_office)) : '' }}
            </div>
            </td>
        </tr>
    </table>

    <!-- ARD Instructions and Re-routing -->
    <table class="two-column">
        <tr>
            <td>
                <div class="section-header">ARD's Instructions:</div>
                <div style="font-size: 12px;">
                    {{ $document->oard && $document->oard->ard_instructions ? $document->oard->ard_instructions : '' }}
                </div>
            </td>
            <td>
                <div class="section-header">Instructions for Final Action:</div>
                <div style="font-size: 12px;">
                    {{ $document->finalAction && $document->finalAction->instructions_for_final_action ? $document->finalAction->instructions_for_final_action : '' }}
                </div>

                <!-- UPDATED: Table-based row layout for instructions -->
                <table class="instructions-grid">
                    <tr>
                        <td>
                            <div class="instructions-item">
                                <input type="checkbox" {{ $document->finalAction && $document->finalAction->no_compliance ? 'checked' : '' }}> No Compliance Required
                            </div>
                        </td>
                        <td>
                            <div class="instructions-item">
                                <input type="checkbox" {{ $document->finalAction && $document->finalAction->document_type == 'Simple' ? 'checked' : '' }}> Simple
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <div class="instructions-item">
                                <input type="checkbox" {{ $document->finalAction && $document->finalAction->document_type == 'Complex' ? 'checked' : '' }}> Complex
                            </div>
                        </td>
                        <td>
                            <div class="instructions-item">
                                <input type="checkbox" {{ $document->finalAction && $document->finalAction->document_type == 'Highly Technical' ? 'checked' : '' }}>
                                Highly Technical
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <div class="instructions-item">
                                <input type="checkbox" {{ $document->finalAction && $document->finalAction->document_type == 'Hotline' ? 'checked' : '' }}> Hotline
                            </div>
                        </td>
                        <td>
                            <div class="instructions-item">
                                <input type="checkbox" {{ $document->finalAction && $document->finalAction->document_type == 'Legal Concern' ? 'checked' : '' }}> Legal
                                Concern
                            </div>
                        </td>
                    </tr>
                </table>

                <div class="section-header" style="margin-top: 10px;">Date and Time Document Re-routed to:</div>
                <?php
$reroutedOffices = [];
if ($document->rerouted && $document->rerouted->office_rerouted) {
    $officeData = $document->rerouted->office_rerouted;

    // Handle different data formats
    if (is_string($officeData)) {
        // Try to decode JSON first
        $decoded = json_decode($officeData, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            $reroutedOffices = $decoded;
        } else {
            // If not JSON, treat as comma-separated string or single value
            $reroutedOffices = array_map('trim', explode(',', $officeData));
        }
    } elseif (is_array($officeData)) {
        $reroutedOffices = $officeData;
    }

    // Remove empty values and ensure array
   $reroutedOffices = array_filter($reroutedOffices, function ($value) {
        return !empty(trim($value));
    });

}
                ?>

                <div style="font-size: 8px; margin: 5px 0;">
                    {{ $document->rerouted && $document->rerouted->date_rerouted ? date('F j, Y', strtotime($document->rerouted->date_rerouted)) : '' }}
                    {{ $document->rerouted && $document->rerouted->time_rerouted ? date('g:i A', strtotime($document->rerouted->time_rerouted)) : '' }}
                </div>

                <!-- FIXED: Proper 3-column layout for re-routing -->
                <table class="route-grid">
                    <tr>
                        <td>
                            <div class="route-item">
                                <input type="checkbox" {{ in_array('Admin Division', $reroutedOffices) ? 'checked' : '' }}> Admin Division
                            </div>
                        </td>
                        <td>
                            <div class="route-item">
                                <input type="checkbox" {{ in_array('CDD', $reroutedOffices) ? 'checked' : '' }}> CDD
                            </div>
                        </td>
                        <td>
                            <div class="route-item">
                                <input type="checkbox" {{ in_array('Finance Division', $reroutedOffices) ? 'checked' : '' }}> Finance Division
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <div class="route-item">
                                <input type="checkbox" {{ in_array('Legal Division', $reroutedOffices) ? 'checked' : '' }}> Legal Division
                            </div>
                        </td>
                        <td>
                            <div class="route-item">
                                <input type="checkbox" {{ in_array('LPDD', $reroutedOffices) ? 'checked' : '' }}> LPDD
                            </div>
                        </td>
                        <td>
                            <div class="route-item">
                                <input type="checkbox" {{ in_array('PMD', $reroutedOffices) ? 'checked' : '' }}> PMD
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <div class="route-item">
                                <input type="checkbox" {{ in_array('SMD', $reroutedOffices) ? 'checked' : '' }}> SMD
                            </div>
                        </td>
                        <td>
                            <div class="route-item">
                                <input type="checkbox" {{ in_array('ED', $reroutedOffices) ? 'checked' : '' }}> ED
                            </div>
                        </td>
                        <td>
                            <div class="route-item">
                                <input type="checkbox" {{ in_array('RSCIG', $reroutedOffices) ? 'checked' : '' }}> RSCIG
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="3">
                            <div class="route-item">
                                <input type="checkbox" {{ in_array('QAHRTS-Task Force', $reroutedOffices) ? 'checked' : '' }}> QAHRTS-Task Force
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <!-- Bottom Section -->
    <table class="bottom-section">
        <tr>
            <td class="route-cell">
                <div class="section-header">Route of Document for Approval:</div>
                <div class="route-line">Date received by OARD:
                    {{ $document->documentApproval && $document->documentApproval->date_received_by_oard_approval ? date('F j, Y', strtotime($document->documentApproval->date_received_by_oard_approval)) : '' }}
                    {{ $document->documentApproval && $document->documentApproval->time_received_by_oard_approval ? date('g:i A', strtotime($document->documentApproval->time_received_by_oard_approval)) : '' }}
                </div>
                <div class="route-line">Date returned to action office for revision:
                    {{ $document->documentApproval && $document->documentApproval->oard_date_returned_to_action_office_for_revision ? date('F j, Y', strtotime($document->documentApproval->oard_date_returned_to_action_office_for_revision)) : '' }}
                </div>
                <div class="route-line">Date received by OARD after revision:
                    {{ $document->documentApproval && $document->documentApproval->date_received_by_oard_after_revision ? date('F j, Y', strtotime($document->documentApproval->date_received_by_oard_after_revision)) : '' }}
                </div>
                <div class="route-line">Date received by ORED:
                    {{ $document->documentApproval && $document->documentApproval->date_received_by_ored ? date('F j, Y', strtotime($document->documentApproval->date_received_by_ored)) : '' }}
                    {{ $document->documentApproval && $document->documentApproval->time_received_by_ored ? date('g:i A', strtotime($document->documentApproval->time_received_by_ored)) : '' }}
                </div>
                <div class="route-line">Date returned to action office for revision:
                    {{ $document->documentApproval && $document->documentApproval->ored_date_returned_to_action_office_for_revision ? date('F j, Y', strtotime($document->documentApproval->ored_date_returned_to_action_office_for_revision)) : '' }}
                </div>
                <div class="route-line">Date received by ORED after revision:
                    {{ $document->documentApproval && $document->documentApproval->date_received_by_ored_after_revision ? date('F j, Y', strtotime($document->documentApproval->date_received_by_ored_after_revision)) : '' }}
                </div>
                <div class="route-line">Date released to action office (APPROVED):
                    {{ $document->documentApproval && $document->documentApproval->date_released_to_action_office ? date('F j, Y', strtotime($document->documentApproval->date_released_to_action_office)) : '' }}
                    {{ $document->documentApproval && $document->documentApproval->time_released_to_action_office ? date('g:i A', strtotime($document->documentApproval->time_released_to_action_office)) : '' }}
                </div>
            </td>
            <td class="upload-cell">
                <div class="section-header">Uploading Final Action:</div>

                <div style="font-size: 8px; margin-top: 5px; border-bottom: 1px solid #000; padding-bottom: 5px;">
                    @if($document->uploadingOfFinalAction && $document->uploadingOfFinalAction->final_action_document)
                        <div>Document: {{ basename($document->uploadingOfFinalAction->final_action_document) }}</div>
                    @else
                        <div>No document uploaded</div>
                    @endif
                </div>

                <div class="section-header" style="margin-top: 8px;">Date Released:</div>
                <div style="font-size: 8px;">
                    {{ $document->uploadingOfFinalAction && $document->uploadingOfFinalAction->date_released ? date('F j, Y', strtotime($document->uploadingOfFinalAction->date_released)) : '' }}
                </div>

                <div class="section-header" style="margin-top: 8px;">Mode:</div>
                <?php
$releaseModes = [];
if ($document->uploadingOfFinalAction && $document->uploadingOfFinalAction->mode_of_release) {
    $modeData = $document->uploadingOfFinalAction->mode_of_release;

    // Handle different data formats
    if (is_string($modeData)) {
        // Try to decode JSON first
        $decoded = json_decode($modeData, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            $releaseModes = $decoded;
        } else {
            // If not JSON, treat as comma-separated string or single value
            $releaseModes = array_map('trim', explode(',', $modeData));
        }
    } elseif (is_array($modeData)) {
        $releaseModes = $modeData;
    }

    // Remove empty values and ensure array
    $releaseModes = array_filter($releaseModes, function ($value) {
        return !empty(trim($value));
    });
}
                ?>
                <div class="mode-item">
                    <input type="checkbox" {{ in_array('Email', $releaseModes) ? 'checked' : '' }}> Email
                </div>
                <div class="mode-item">
                    <input type="checkbox" {{ in_array('Hand Carry', $releaseModes) ? 'checked' : '' }}> Hand Carry
                </div>
                <div class="mode-item">
                    <input type="checkbox" {{ in_array('Courier', $releaseModes) ? 'checked' : '' }}> Courier
                </div>
                <div class="mode-item">
                    <input type="checkbox" {{ in_array('Fax', $releaseModes) ? 'checked' : '' }}> Fax
                </div>
                <div class="mode-item">
                    <input type="checkbox" {{ in_array('Postal Services', $releaseModes) ? 'checked' : '' }}> Postal
                    Services
                </div>
            </td>
        </tr>
    </table>

    <!-- Final Action Document Section -->
    <div style="margin-top: 20px;">
        @if($document->uploadingOfFinalAction && $document->uploadingOfFinalAction->final_action_document)
            <div style="text-align: center; font-weight: bold; margin-bottom: 10px; font-size: 12px;">
                ATTACHED FINAL ACTION DOCUMENT
            </div>
            <div style="border: 2px solid #000; padding: 10px; text-align: center;">
                <div style="font-size: 10px; margin-bottom: 5px;">
                    Document: {{ basename($document->uploadingOfFinalAction->final_action_document) }}
                </div>
                <div style="font-size: 8px; color: #666;">
                    Note: The attached PDF document will be merged with this form when printed.
                </div>
            </div>
        @else
            <div style="text-align: center; padding: 20px; border: 2px dashed #ccc;">
                <div style="font-size: 10px; color: #666;">
                    No final action document uploaded
                </div>
            </div>
        @endif
    </div>
</body>

</html>
