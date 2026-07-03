<!DOCTYPE html>
<html>
<head>
    <title>Password Reset</title>
</head>
<body>
    <div style="max-width: 600px; margin: 0 auto; font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 40px; text-align: center; color: white;">
            <h1 style="margin: 0; font-size: 28px;">UniFees Password Reset</h1>
        </div>
        
        <div style="padding: 40px; background: #f8f9fa;">
            <h2 style="color: #333; margin-bottom: 20px;">Hi {{ $user->name }},</h2>
            
            <p>You recently requested to reset your UniFees account password. Click the button below to set a new password:</p>
            
            <div style="text-align: center; margin: 30px 0;">
                <a href="{{ route('password.reset', $token) }}" 
                   style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 14px 32px; text-decoration: none; border-radius: 8px; font-weight: 600; display: inline-block; font-size: 16px;">
                    Reset Password
                </a>
            </div>
            
            <p><strong>This link will expire in 24 hours.</strong></p>
            
            <p style="margin-top: 30px; font-size: 14px; color: #666;">
                If you didn't request this, please ignore this email.
            </p>
            
            <hr style="margin: 40px 0; border: none; border-top: 1px solid #eee;">
            
            <div style="text-align: center; font-size: 12px; color: #999;">
                <p>UniFees University Fee Management System</p>
            </div>
        </div>
    </div>
</body>
</html>

