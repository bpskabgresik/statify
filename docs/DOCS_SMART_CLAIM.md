# Smart Certificate Claim Flow Documentation

## Overview
The Smart Certificate Claim flow is designed to streamline the process for users attending an event to claim their certificates. It intelligently bridges the gap between the **Attendance Form**, **Registration**, and **Login**.

## Flowchart Logic

### 1. Attendance Submission (`user/attendance.php`)
- **Trigger**: User submits the attendance form.
- **Process**:
    1.  **Data Extraction**: The system scans submitted fields using heuristics to find:
        -   `Email` (based on label 'email' or field type)
        -   `Phone`/`HP` (based on label 'hon', 'wa', 'hp') -> Treated as potential **Username**.
        -   `Full Name`
        -   `Institution`
    2.  **User Verification**:
        -   Checks `users` table: `WHERE email = ? OR username = ?` (using phone as username).
        -   **If Found**: 
            -   Sets `$is_registered = true`.
            -   Fetches the **actual `username`** from the database.
        -   **If Not Found**:
            -   Sets `$is_registered = false`.
    3.  **Session Storage**: Stores all detected data + `is_registered` status + `found_username` in `$_SESSION['attendance_smart_claim']`.
    4.  **UI Feedback**: Displays a "Terima Kasih" modal.
        -   *Registered Users*: Button "Login untuk Cetak" -> links to `auth/login.php`.
        -   *Guest Users*: Button "Ya, Cetak Sertifikat" -> links to `user/register.php`.

### 2. Login Logic (`auth/login.php`)
- **Trigger**: User arrives from Attendance (or manually).
- **Pre-fill**:
    -   Checks `$_SESSION['attendance_smart_claim']`.
    -   If `found_username` exists, pre-fills the **Username** field.
    -   Fallback: Pre-fills with `phone` if no `found_username` (e.g., manual flow or edge case).
- **Authentication**:
    -   **Strictly checks `username` only**. (Email login is disabled per policy).
    -   Verifies password.
- **Post-Login Redirect**:
    -   If URL contains `action=claim_cert&event_id=X`:
        -   Redirects to `user/generate_cert.php?id=X&auto_register=1`.

### 3. Registration Logic (`user/register.php`)
- **Trigger**: User arrives from Attendance with `?from_attendance=1`.
- **Pre-fill**:
    -   Checks `$_SESSION['attendance_smart_claim']`.
    -   Populates: `Full Name`, `Email`, `Institution`.
    -   Populates `Username` with the `phone` number (if detected).
- **Post-Registration**:
    -   If URL contains `event_id=X`:
        -   Auto-registers user as a participant for that event.
    -   Redirects to Login.

### 4. Certificate Generation (`user/generate_cert.php`)
-   Verifies User is logged in.
-   Verifies Event is 'past' (completed).
-   Generates/Displays Certificate.

## Database Dependencies
-   `users` table: Must have `username`, `email` columns.
-   `participants` table: Links `user_id` and `event_id`.
