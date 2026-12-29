attendance (check-in/check-out)

this time we need to capcher the location and face athontication store along with time 






Base Url: http://localhost:8080/api/v1

1. Authentication
Endpoint: POST /employee/login Payload:

json
{
    "email": "employee@example.com",
    "password": "password123"
}
Response: Returns a token. Copy this token for the Authorization header in all subsequent requests.

2. Dashboard
Endpoint: GET /employee/dashboard 
Payload: None

Returns attendance info, leave balance, upcoming holidays, etc.

3. Attendance
Endpoint: POST /employee/attendance/check-in 
Payload: (JSON or x-www-form-urlencoded)
- latitude: 12.9716 (required)
- longitude: 77.5946 (required)
- address: "123 Main St, Bangalore" (required)
- image: (NOT REQUIRED anymore)

Endpoint: POST /employee/attendance/check-out 
Payload: (JSON or x-www-form-urlencoded)
- latitude: 12.9716 (required)
- longitude: 77.5946 (required)
- address: "123 Main St, Bangalore" (required)

Endpoint: POST /employee/attendance/reason
Payload: (JSON or x-www-form-urlencoded)
- attendance_id: 123
- late_reason: Traffic jam

4. Daily Reports
Endpoint: POST /employee/reports/create 
Payload:
json
{
    "project_id": 1,
    "task_description": "Designed the login API",
    "hours_worked": "8.5",
    "report_date": "2026-01-26",
    "work_type": "Development"
}
project_id: ID from epms_projects.
work_type: Optional (Default: 'Other').

5. Leave Application
Endpoint: POST /employee/leaves/apply 
Payload:
json
{
    "leave_type": "Casual",
    "from_date": "2026-02-01",
    "to_date": "2026-02-02",
    "reason": "Personal work"
}
leave_type: 'Casual Leave', 'Sick Leave', 'Emergency Leave', 'Earned Leave', 'Period Leave', etc.
Note: The system automatically splits "Paid" vs "Excess" (LOP) days based on the user's balance.
6. Work From Home (WFH)
Endpoint: POST /employee/wfh/request 

Payload:
json
{
    "from_date": "2026-02-05",
    "to_date": "2026-02-05",
    "reason": "Car repair"
}
7. Task Management
Endpoint: POST /employee/tasks/{id}/status 

Example: POST /employee/tasks/15/status 

Payload:

json
{
    "status": "in_progress"
}
status: 'todo', 'in_progress', 'hold', 'completed'.


8. Overtime
Endpoint: POST /employee/overtime/request 

Payload:

json
{
    "ot_date": "2026-01-25",
    "ot_hours": "2.5",
    "reason": "Project deadline",
    "project_id": 1,
    "ot_type": "outside_hours",
    "work_type": "Tech"
}

9. GET Lists (Data Retrieval)
Use GET for the following to retrieve lists of items:

GET /employee/attendance (History)
GET /employee/reports (My Reports)
GET /employee/leaves (My Leave Requests)
GET /employee/wfh (My WFH Requests)
GET /employee/tasks (My Tasks)
GET /employee/notifications

### 12. Notifications
#### Mark Read
*   **URL**: `POST /employee/notifications/{id}/read`
*   **Response**: `{"status": true, "message": "Notification marked as read"}`

#### Delete Notification
*   **URL**: `POST /employee/notifications/{id}/delete`
*   **Response**: `{"status": true, "message": "Notification deleted"}`

GET /employee/payslips
GET /employee/documents
GET /employee/profile

### 10. Profile Management

#### Get Profile
*   **URL:** `GET /employee/profile`
*   **Headers:** `Authorization: Bearer <token>`
*   **Response:** `{"status": true, "data": { ...emp_details... }}`

#### Update Profile
*   **URL:** `POST /employee/profile/update`
*   **Headers:** `Authorization: Bearer <token>`
*   **Payload:** (Multipart/Form-Data)
    ```json
    {
        "first_name": "Sandeep",
        "middle_name": "Kumar",
        "last_name": "Sharma",
        "empDob": "1990-01-01",
        "empContact": "9876543210",
        "empCurrentaddr": "Bangalore, India",
        "empPermanentaddr": "Delhi, India",
        "emergency_contact_person": "Father Name",
        "emergency_contact_num": "9988776655",
        "profile_image": "(File Object) - Optional"
    }
    ```
    ```
*   **Response:**
    ```json
    {
        "status": true,
        "message": "Profile updated successfully",
        "data": { ...updated_emp_details... }
    }
    ```

#### Upload Profile Image
*   **URL:** `POST /employee/profile/upload-image`
*   **Headers:** `Authorization: Bearer <token>`
*   **Payload:** (Multipart/Form-Data)
    * `profile_image`: (File Object) - Required. Allowed formats: JPG, JPEG, PNG, WEBP, GIF (Max 2MB).
*   **Response:**
    ```json
    {
        "status": true,
        "message": "Profile image uploaded successfully",
        "data": { 
            "profile_image_url": "http://..." 
        }
    }
    ```

#### Upload Documents (ID & Address Proofs)
*   **URL:** `POST /employee/profile/upload-documents`
*   **Headers:** `Authorization: Bearer <token>`
*   **Payload:** (Multipart/Form-Data) - At least one field is required. Uploads are strictly independent.
    * `id_proof`: (File Object) - Optional (ex: PAN Card). Allowed formats: PDF, JPG, JPEG, PNG, WEBP (Max 5MB).
    * `address_proof`: (File Object) - Optional (ex: Aadhar Card). Allowed formats: PDF, JPG, JPEG, PNG, WEBP (Max 5MB).
*   **Response:**
    ```json
    {
        "status": true,
        "message": "Documents uploaded successfully",
        "data": { 
            "id_proof_url": "http://.../pan.pdf",
            "address_proof_url": "http://.../aadhar.jpg"
        }
    }
    ```

### 11. General / Dropdowns
GET /employee/projects
GET /employee/work-types
