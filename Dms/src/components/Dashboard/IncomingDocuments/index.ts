// src/components/store/incomingDocuments/types.ts or similar file
export interface Document {
  id: number;
  number: string;
  subject: string;
  documentDeadline: string;
  artaDeadline: string;
  referredTo: string; // Added new field
}
