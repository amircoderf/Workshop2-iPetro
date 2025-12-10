# Template Update Instructions for Photo Grouping & Front Page Summary

## Overview
The system now supports:
1. Photo grouping where up to 3 photos can be grouped together (e.g., Photo 1.1, 1.2, 1.3)
2. Front page summary with findings grouped by External/Internal and recommendations list

## PART 1: Front Page Summary (NEW)

Add these placeholders to your template's **front page** or **cover page**:

### ${external_findings}
Displays external findings with sub-numbering (1.1, 1.2, 1.3...).
**Note:** Header NOT included - add your own header in the template.

Example output:
```
1.1 Corrosion detected on external surface
1.2 Paint peeling observed
```

### ${internal_findings}
Displays internal findings with sub-numbering (2.1, 2.2, 2.3...).
**Note:** Header NOT included - add your own header in the template.

Example output:
```
2.1 Internal valve showing wear
2.2 Gasket degradation noted
```

### ${front_page_recommendations}
Displays all unique recommendations in numbered list:

Example output:
```
Recommendations:
1. Replace corroded components immediately
2. Schedule re-coating within 30 days
3. Monitor internal components monthly
```

### Suggested Front Page Layout:
```
INSPECTION REPORT
Report No: ${report_no}
Date: ${report_date}
Equipment: ${equipment_tag}

═══════════════════════════════════

SUMMARY OF FINDINGS

1. External Findings:
${external_findings}

2. Internal Findings:
${internal_findings}

RECOMMENDATIONS
${front_page_recommendations}

═══════════════════════════════════
```

**Important:** 
- Add your own headers ("1. External Findings:", "2. Internal Findings:", "RECOMMENDATIONS") in the template
- Format headers with bold, colors, or any styling you want
- The variables only contain the numbered list items without headers

## PART 2: Photo Table Variables

### Required Template Variables

Update your Word template (`resources/templates/inspection_template_corrected.docx`) to include the following variables in the photo table row:

### In the Photo Table Row:
Replace or add the following variables. **All 3 photos from a group appear in ONE row with combined findings/recommendations:**

1. **Photo Label**: `${photo_label#row}` - Displays "Photo 1", "Photo 2", etc.
2. **Photo 1 Image**: 
   - Number: `${photo1_number#row}` - Displays "1.1", "2.1", etc.
   - Image: `${photo1_image#row}` - First photo image
3. **Photo 2 Image**: 
   - Number: `${photo2_number#row}` - Displays "1.2", "2.2", etc.
   - Image: `${photo2_image#row}` - Second photo image
4. **Photo 3 Image**: 
   - Number: `${photo3_number#row}` - Displays "1.3", "2.3", etc.
   - Image: `${photo3_image#row}` - Third photo image
5. **Findings**: `${findings#row}` - All findings listed with photo numbers (1.1, 1.2, 1.3)
6. **Recommendations**: `${recommendations#row}` - All recommendations listed with photo numbers (1.1, 1.2, 1.3)

### Example Table Structure in Word:

**Option 1: All photos in one row (simpler)**

| Photo | Photo 1.1 | Photo 1.2 | Photo 1.3 | Findings | Recommendations |
|-------|-----------|-----------|-----------|----------|-----------------|
| ${photo_label#row} | ${photo1_number#row}<br>${photo1_image#row} | ${photo2_number#row}<br>${photo2_image#row} | ${photo3_number#row}<br>${photo3_image#row} | **FINDINGS:**<br>${findings#row} | **RECOMMENDATIONS:**<br>${recommendations#row} |

**Option 2: 2x2 Grid Layout (photos 1.1 & 1.2 side-by-side, 1.3 below)**

For this layout, create a nested table within the Photos cell:

| Photo | Photos | Findings | Recommendations |
|-------|--------|----------|-----------------|
| ${photo_label#row} | **[Create 2x2 table here]**<br>Row 1: ${photo1_number#row} ${photo1_image#row} \| ${photo2_number#row} ${photo2_image#row}<br>Row 2: ${photo3_number#row} ${photo3_image#row} | **FINDINGS:**<br>${findings#row} | **RECOMMENDATIONS:**<br>${recommendations#row} |

To create the 2x2 grid in Word:
1. In the "Photos" cell, insert a 2x2 table
2. Top-left cell: Put `${photo1_number#row}` and `${photo1_image#row}`
3. Top-right cell: Put `${photo2_number#row}` and `${photo2_image#row}`
4. Bottom-left cell: Put `${photo3_number#row}` and `${photo3_image#row}`
5. Bottom-right cell: Leave empty or merge with bottom-left

**Important**: 
- Make sure the variable `${row}` exists in one of the cells (this is the anchor for cloning rows)
- The system will automatically clone this row for each photo GROUP (not each photo)
- If a group has less than 3 photos, the empty positions will be blank
- Variables will be replaced with: `${photo1_number#1}`, `${photo1_number#2}`, etc.
- **BOLD FORMATTING**: In your Word template, type "FINDINGS:" and "RECOMMENDATIONS:" as headers and format them as bold, then place the `${findings#row}` and `${recommendations#row}` variables below them
- This allows you to have bold headers in the template that will be preserved in the generated document

## How It Works

### Photo Grouping:
- Photos are organized in groups
- Each group can have 1-3 photos
- Photos in a group are numbered like: 1.1, 1.2, 1.3
- The group header "Photo 1" appears at the top of each group

### Example Output:
If you have:
- Group 1 with 3 photos (1.1, 1.2, 1.3)
- Group 2 with 2 photos (2.1, 2.2)
- Group 3 with 1 photo (3.1)

The report will show (each group in ONE row):
```
Photo 1 | 1.1 [image] | 1.2 [image] | 1.3 [image] | FINDINGS:          | RECOMMENDATIONS:
                                                     1.1: [finding]     | 1.1: [recommendation]
                                                     1.2: [finding]     | 1.2: [recommendation]
                                                     1.3: [finding]     | 1.3: [recommendation]

Photo 2 | 2.1 [image] | 2.2 [image] | (empty)     | FINDINGS:          | RECOMMENDATIONS:
                                                     2.1: [finding]     | 2.1: [recommendation]
                                                     2.2: [finding]     | 2.2: [recommendation]

Photo 3 | 3.1 [image] | (empty)     | (empty)     | FINDINGS:          | RECOMMENDATIONS:
                                                     3.1: [finding]     | 3.1: [recommendation]
```

## Database Changes

The following changes have been made to support this feature:

### Photos Table:
- Added `photo_group` (integer) - The group number (1, 2, 3, etc.)
- Added `group_position` (integer) - Position within the group (1, 2, or 3)
- Removed `parent_photo_id` and `sub_order` (old approach)

### Photo Model:
- `photo_number` attribute auto-generates numbers like "1.1", "1.2", "1.3"
- `getGroupedPhotos()` method returns photos organized by groups
- `getNextGroupNumber()` method finds the next available group number

## Usage

### Uploading Photos:

1. **New Photo Group**: 
   - Select "New Photo Group" option
   - Upload 1-3 photos
   - Creates a new group (Photo 1, Photo 2, etc.)

2. **Add to Existing Group**: 
   - Select "Add to Existing Group" option
   - Choose which group to add to
   - Upload photos (maximum 3 photos per group total)
   - Or click "Add More Photos" button on any group card

### Managing Photo Reports:

Each photo in a group can have:
- Its own finding (from library or custom)
- Its own recommendation (from library or custom)
- Individual caption

This allows detailed documentation where one inspection area (Photo 1) can have multiple views (1.1, 1.2, 1.3) each with specific findings and recommendations.
