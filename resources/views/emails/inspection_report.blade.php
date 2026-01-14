<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { padding: 20px; border: 1px solid #eee; border-radius: 10px; max-width: 600px; margin: auto; }
        .header { background: #4f46e5; color: #ffffff; padding: 15px; border-radius: 8px 8px 0 0; text-align: center; }
        .content { padding: 20px; }
        .footer { font-size: 12px; color: #777; margin-top: 20px; border-top: 1px solid #eee; padding-top: 10px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>New Inspection Report Ready</h2>
        </div>
        <div class="content">
            <p>Hi <strong>{{ $inspection->inspector->name }}</strong>,</p>
            
            <p>The inspection for <strong>{{ $inspection->equipment->tag_no }}</strong> (Report No: {{ $inspection->report_no }}) has been completed and is ready for your review.</p>
            
            <p><strong>Please find the detailed inspection report attached to this email.</strong></p>
            
            <p>If you have any questions or require further clarification, please contact the manager.</p>
            
            <p>Best regards,<br>
            <strong>{{ config('app.name') }} Team</strong></p>
        </div>
        <div class="footer">
            This is an automated notification. Please do not reply directly to this email.
        </div>
    </div>
</body>
</html>