# Report Preview Feature

## Overview
A new preview page has been added that allows users to review and edit report content before generating the final DOCX document.

## Features

### 1. Visual Preview
- Displays all photo groups with their associated images
- Shows photos in a 3-column grid (matching the report layout)
- Displays photo numbers (1.1, 1.2, 1.3, etc.)
- Shows photo descriptions

### 2. Editable Content
- **Findings**: Each finding can be edited in a textarea
- **Recommendations**: Each recommendation can be edited in a textarea
- All text areas auto-resize as you type
- Changes are saved back to the database

### 3. Inspection Details
- Shows key inspection information at the top:
  - Inspection Number
  - Date
  - Plant Name
  - Equipment Name
  - Inspector Name
  - Manager Name

### 4. Actions Available
- **Back to Photos**: Return to photo management page
- **Save Changes**: Save edited findings and recommendations
- **Save & Generate DOCX**: Save changes and immediately download the report
- **Generate DOCX**: Download report without saving changes (from header)

## How to Use

### Accessing the Preview
1. Navigate to an inspection's photo page
2. Click the **"Preview Report"** button (purple button)
3. The preview page will load with all current data

### Editing Content
1. Click into any finding or recommendation textarea
2. Edit the text as needed
3. The textarea will automatically resize
4. Click **"Save Changes"** to persist your edits

### Generating the Report
**Option 1: Quick Generate**
- Click the **"Generate DOCX"** button in the header
- Downloads the report immediately with current database content

**Option 2: Save and Generate**
- Edit findings/recommendations as needed
- Click **"Save & Generate DOCX"** button
- Saves your changes and downloads the report

## Technical Implementation

### Routes
- `GET /inspections/{inspection}/report/preview` - Show preview page
- `PUT /inspections/{inspection}/report/update` - Save edited content

### Controller Methods
**ReportController::preview()**
- Loads inspection with all relationships
- Gets grouped photos using `Photo::getGroupedPhotos()`
- Returns preview view with data

**ReportController::updateFromPreview()**
- Validates findings and recommendations arrays
- Updates PhotoReport records with custom_finding and custom_recommendation
- Security check: ensures photos belong to the inspection
- Redirects back to preview with success message

### View Template
**resources/views/reports/preview.blade.php**
- Extends layouts.app
- Displays inspection details
- Iterates through grouped photos
- Shows editable textareas for findings/recommendations
- Includes JavaScript for auto-resizing textareas

### Data Flow
1. User navigates to preview
2. Controller loads grouped photos with relationships
3. View displays current findings/recommendations in textareas
4. User edits content
5. Form submits to update route
6. Controller updates PhotoReport.custom_finding and custom_recommendation
7. User redirected back to preview with success message
8. User can generate DOCX with updated content

## Styling
- Uses Tailwind CSS for responsive design
- Color-coded sections:
  - Findings: Yellow (border-yellow-600, bg-yellow-50)
  - Recommendations: Blue (border-blue-600, bg-blue-50)
- Font Awesome icons for visual clarity
- Auto-sizing textareas for better UX

## Security
- All routes protected by 'auth' middleware
- Photo ownership validated in update method
- Only photos belonging to the inspection can be updated
- Uses Laravel's CSRF protection (@csrf token)

## Future Enhancements (Optional)
- Add inline photo upload from preview
- Allow reordering of photo groups
- Add real-time preview of DOCX format
- Add "Discard Changes" button
- Track revision history
- Add print preview option
