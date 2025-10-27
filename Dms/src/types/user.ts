export interface Office {
    id: string;
    name: string;
    code: string;
}

export interface User {
    id: string | number;
    department: string; // Made this required as per your logic.
    name: string;
    user_dept: string;
    email: string;
    status: 'Activated' | 'Deactivated'; // Explicitly set to match the app's values.
    fullName: string;
    division: string;
    role: 'admin' | 'user' | 'guest'; // This is the single source of truth for the role.
    avatar?: string;
    office: Office; // Made this required to avoid potential null checks.
    password?: string;
}
