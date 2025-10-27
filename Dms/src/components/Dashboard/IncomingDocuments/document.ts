import { ref } from 'vue'
import apiClient from '@/services/api'
import toast from '@/components/ui/message/toast'


export const allDocuments = ref<any[]>([])
export const currentPage = ref(1)
export const itemsPerPage = ref(10)
export const totalItems = ref(0)
export const isLoading = ref(true)

const parseOffices = (officeData: any): string[] => {
if (!officeData) return []
try {
 if (typeof officeData === 'string') return JSON.parse(officeData)
 if (Array.isArray(officeData)) return officeData
} catch (e) {
}
return []
}

const deduplicateDocuments = (documents: any[]): any[] => {
const seenIds = new Set()
return documents.filter((doc) => {
 const id = doc.incoming_initial_id
 if (seenIds.has(id)) return false
 seenIds.add(id)
 return true
})
}


export const formatReferredOffice = (doc: any): string => {
    if (!doc) return '—'

    const parseOffices = (officeData: any): string[] => {
        if (!officeData) return []
        try {
            if (typeof officeData === 'string') return JSON.parse(officeData)
            if (Array.isArray(officeData)) return officeData
        } catch (e) {
            return [String(officeData).trim()].filter(Boolean);
        }
        return []
    }

    const UPPERCASE_ACRONYMS = [
        'ARD MS', 'ARD TS', 'RSCIG', 'SMD', 'PMD', 'CDD', 'ED', 'LPDD',
        'MGB', 'EMB', 'ORED', 'HEA', 'ADMIN DIVISION', 'FINANCE DIVISION',
        'LEGAL DIVISION'
    ];

    const ARD_MS_GROUP = ['ADMIN DIVISION', 'FINANCE DIVISION', 'LEGAL DIVISION', 'PMD', 'RSCIG'];
    const ARD_TS_GROUP = ['CDD', 'ED', 'LPDD', 'SMD', 'OARDTS-TASK FORCE'];

    const formatOfficeName = (name: string): string => {
        const upperCase = name.toUpperCase().trim();
        if (UPPERCASE_ACRONYMS.includes(upperCase)) {
            return upperCase;
        }
        return upperCase.split(' ')
            .map(word => word.charAt(0).toUpperCase() + word.slice(1).toLowerCase())
            .join(' ');
    };

    const reroutedOffices = parseOffices(doc.rerouted?.office_rerouted);
    const finalActionOffices = parseOffices(doc.oard?.final_action_office);
    const referredOffices = parseOffices(doc.referred_office);

    let reroutedUpper = reroutedOffices.map(o => o.toUpperCase().trim());
    const finalActionUpper = finalActionOffices.map(o => o.toUpperCase().trim());
    const referredUpper = referredOffices.map(o => o.toUpperCase().trim());

    // ✅ FIXED: Only check for reroute if there actually IS a reroute
    const hasOfficeRerouted = (officeName: string): boolean => {
        // ✅ If no reroute exists, return false immediately
        if (reroutedOffices.length === 0) return false;

        const officeUpper = officeName.toUpperCase().trim();

        const officeHistory = doc.final_action_history?.find((h: any) =>
            h.office_name?.toUpperCase().trim() === officeUpper
        );

        if (!officeHistory) return false;

        if (officeUpper === 'RSCIG') {
            const hasNoCompliance = officeHistory.no_compliance === true;
            const hasReroutedAway = !reroutedUpper.includes('RSCIG');
            return hasNoCompliance || hasReroutedAway;
        }

        const hasSubmittedAction = !!(
            officeHistory.instructions_for_final_action ||
            officeHistory.document_type ||
            officeHistory.no_compliance
        );

        const hasReroutedAway = !reroutedUpper.includes(officeUpper);

        // ✅ FIXED: Office rerouted only if they submitted AND they're NOT in destination
        // AND there's actually a reroute record
        return hasSubmittedAction && hasReroutedAway;
    };

    const hasArdCompleted = (ardOffice: 'ARD MS' | 'ARD TS'): boolean => {
        const groupOffices = ardOffice === 'ARD MS' ? ARD_MS_GROUP : ARD_TS_GROUP;
        return finalActionUpper.some(o => groupOffices.includes(o));
    };

    // ✅ SCENARIO 1: No final action offices AND no reroute
    if (finalActionOffices.length === 0 && reroutedOffices.length === 0) {
        if (referredOffices.length === 0) {
            return 'ORED/HEA';
        }

        const filteredReferredOffices = referredOffices.filter(office => {
            const officeUpper = office.toUpperCase().trim();
            return officeUpper !== 'ORED' && officeUpper !== 'HEA';
        });

        if (filteredReferredOffices.length === 0) {
            return 'ORED/HEA';
        }

        return filteredReferredOffices.map(o => formatOfficeName(o)).join(', ');
    }

    // ✅ SCENARIO 2: Final action offices exist OR reroute exists
    if (finalActionOffices.length > 0 || reroutedOffices.length > 0) {
        const activeOffices = new Set<string>();
        const officesThatRerouted = new Set<string>();

        // ✅ FIXED: Only check who rerouted if there IS a reroute
        if (reroutedOffices.length > 0) {
            finalActionUpper.forEach(office => {
                if (hasOfficeRerouted(office)) {
                    officesThatRerouted.add(office);
                }
            });

            referredUpper.forEach(office => {
                if (hasOfficeRerouted(office)) {
                    officesThatRerouted.add(office);
                }
            });
        }

        // Build active offices list
        referredUpper.forEach(office => activeOffices.add(office));
        finalActionUpper.forEach(office => activeOffices.add(office));

        if (reroutedOffices.length > 0) {
            reroutedUpper.forEach(office => activeOffices.add(office));
        }

        // ARD MS logic
        if ((referredUpper.includes('ARD MS') || finalActionUpper.includes('ARD MS')) && !officesThatRerouted.has('ARD MS')) {
            if (hasArdCompleted('ARD MS')) {
                activeOffices.delete('ARD MS');
            } else {
                ARD_MS_GROUP.forEach(office => {
                    if (!reroutedUpper.includes(office)) {
                        activeOffices.delete(office);
                    }
                });
                activeOffices.add('ARD MS');
            }
        }

        // ARD TS logic
        if ((referredUpper.includes('ARD TS') || finalActionUpper.includes('ARD TS')) && !officesThatRerouted.has('ARD TS')) {
            if (hasArdCompleted('ARD TS')) {
                activeOffices.delete('ARD TS');
            } else {
                const hasAnyGroupMemberRerouted = ARD_TS_GROUP.some(office =>
                    officesThatRerouted.has(office)
                );

                ARD_TS_GROUP.forEach(office => {
                    if (!reroutedUpper.includes(office)) {
                        activeOffices.delete(office);
                    }
                });

                if (!hasAnyGroupMemberRerouted) {
                    activeOffices.add('ARD TS');
                }
            }
        }

        // RSCIG logic
        if ((referredUpper.includes('RSCIG') || finalActionUpper.includes('RSCIG')) && !officesThatRerouted.has('RSCIG')) {
            const rscigHistory = doc.final_action_history?.find((h: any) =>
                h.office_name?.toUpperCase().trim() === 'RSCIG'
            );

            const hasNoCompliance = rscigHistory?.no_compliance === true;
            const hasRscigRerouted = reroutedOffices.length > 0 && !reroutedUpper.includes('RSCIG');

            if (!hasNoCompliance && !hasRscigRerouted) {
                activeOffices.add('RSCIG');
            }
        }

        // Remove offices that rerouted
        officesThatRerouted.forEach(office => {
            activeOffices.delete(office);
        });

        const finalList = Array.from(activeOffices)
            .filter(o => o && o.trim())
            .map(o => formatOfficeName(o));

        return finalList.length > 0 ? finalList.join(', ') : '—';
    }

    return '—'
}
export const isConfidential = (doc: any): boolean => {
return doc.document_classification?.toLowerCase() === 'confidential'
}

export const formatDisplayDate = (dateString: string | null | undefined): string => {

if (!dateString) {
return '—'
}

if (dateString.toUpperCase().trim() === 'NOT APPLICABLE') {
return 'Not Applicable'
}

// Attempt to parse and format the date
const date = new Date(`${dateString}T00:00:00Z`)
if (isNaN(date.getTime())) return 'Invalid Date'
return date.toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric', timeZone: 'UTC' })
}

export const fetchAllDocuments = async () => {
try {
isLoading.value = true
const response = await apiClient.get('/dms/documents', {
params: {
page: currentPage.value,
per_page: itemsPerPage.value,
sort_by: 'created_at',
sort_order: 'desc',
},
})

const rawDocuments = response.data.data

allDocuments.value = deduplicateDocuments(rawDocuments)

totalItems.value = response.data.total
currentPage.value = response.data.current_page
} catch (error) {
console.error('Failed to fetch documents:', error)
toast.addToast({ title: 'Error', description: 'Failed to fetch documents from server.', type: 'error' })
} finally {
isLoading.value = false
}
}
export const deleteDocument = async (docId: number, docNo: string) => {
isLoading.value = true
try {
await apiClient.delete(`/dms/documents/${docId}`)
toast.addToast({ title: 'Success!', description: `Document ${docNo} deleted.`, type: 'success' })
await fetchAllDocuments()
} catch (error) {
console.error('Failed to delete document:', error)
toast.addToast({
title: 'Error',
description: error.response?.data?.message || `Failed to delete document ${docNo}.`,
type: 'error',
})
} finally {
isLoading.value = false
}
}
