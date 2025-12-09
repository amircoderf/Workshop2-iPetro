# Role-Based Access Control

## Overview
The system now implements proper role-based access control with three distinct roles:

## User Roles

### 1. **Admin** (System Administrator)
- **Primary Responsibilities:**
  - System configuration and data setup
  - Manage plants and equipment
  - Manage findings/recommendations library
  - Import/export data
  
- **Access:**
  - ✅ Full CRUD on Plants
  - ✅ Full CRUD on Equipment (including photo management)
  - ✅ Full CRUD on Findings library
  - ✅ Full CRUD on Recommendations library
  - ✅ Export/Import library data (JSON)
  - ✅ View all inspections (read-only)
  - ❌ Cannot create or manage inspections

### 2. **Manager** (Inspection Manager)
- **Primary Responsibilities:**
  - Create and assign inspections to inspectors
  - Review and approve/reject inspection reports
  - Monitor inspection progress
  - Download final reports
  
- **Access:**
  - ✅ Create inspections
  - ✅ Assign inspections to inspectors
  - ✅ Approve/reject inspection reports
  - ✅ View all inspections they created
  - ✅ Download DOCX reports
  - ✅ View plants/equipment (read-only)
  - ✅ View findings/recommendations library (read-only)
  - ❌ Cannot add/edit/delete plants or equipment
  - ❌ Cannot add/edit/delete library items

### 3. **Inspector**
- **Primary Responsibilities:**
  - Complete assigned inspections
  - Upload and manage inspection photos
  - Write findings and recommendations
  - Submit reports for manager approval
  
- **Access:**
  - ✅ View assigned inspections
  - ✅ Upload photos for inspections
  - ✅ Create photo reports (findings/recommendations)
  - ✅ Submit inspections for review
  - ✅ View plants/equipment (read-only)
  - ✅ View findings/recommendations library (read-only for selection)
  - ❌ Cannot create inspections
  - ❌ Cannot approve/reject inspections
  - ❌ Cannot add/edit/delete plants or equipment
  - ❌ Cannot add/edit/delete library items

## Default Admin Account
After running the seeder, you can login with:
- **Email:** `admin@inspection.com`
- **Password:** `admin123`

⚠️ **Important:** Change this password immediately after first login!

## Navigation Changes
The sidebar has been reorganized:

### All Users Can Access:
- Dashboard
- Inspections (filtered by role)
- Photo Reports
- **Reference Section:**
  - Plants (view only)
  - Equipment (view only)
  - Findings (view only for selection)
  - Recommendations (view only for selection)
- Profile Settings

### Admin-Only Features:
- Add/Edit/Delete buttons on Plants pages
- Add/Edit/Delete buttons on Equipment pages
- Add/Edit/Delete buttons on Findings pages
- Add/Edit/Delete buttons on Recommendations pages
- Import/Export functionality
- Bulk import equipment
- Equipment photo management

### Manager-Only Features:
- Create Inspection button
- Inspection status filters (Draft, Pending, Approved, Rejected)
- Approve/Reject buttons on inspection reports

## Security Implementation
- Middleware: `admin` middleware protects all admin-only routes
- Route Protection: Management routes use `except(['index', 'show'])` to allow viewing
- View Guards: `@if(Auth::user()->isAdmin())` hides UI elements
- Model Methods: `canManagePlants()`, `canManageLibrary()` helper methods

## Benefits
✅ **Proper Separation of Concerns:** Each role focuses on their responsibilities
✅ **Data Integrity:** Prevents accidental changes by non-admin users
✅ **Better Workflow:** Managers focus on inspection oversight, not data entry
✅ **Scalability:** Easy to add more roles (e.g., viewer, auditor)
✅ **Security:** Critical data management restricted to admins only

## Migration Path
All existing users remain unchanged. To convert a user to admin:
```sql
UPDATE users SET role = 'admin' WHERE email = 'your@email.com';
```

Or use the seeder to create new admin users.
