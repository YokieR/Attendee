<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>DeKUT Attendee Verification Code</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1e293b;">
    <table border="0" cellpadding="0" cellspacing="0" width="100%" style="table-layout: fixed; background-color: #f1f5f9; padding: 24px 0;">
        <tr>
            <td align="center">
                <table border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 580px; background-color: #ffffff; border-radius: 10px; overflow: hidden; border: 1px solid #e2e8f0;">
                    <!-- Institutional Header -->
                    <tr>
                        <td align="center" style="background-color: #1a365d; padding: 28px 24px;">
                            <h1 style="margin: 0; color: #ffffff; font-size: 20px; font-weight: 700; letter-spacing: 0.5px;">DEDAN KIMATHI UNIVERSITY OF TECHNOLOGY</h1>
                            <p style="margin: 6px 0 0 0; color: #93c5fd; font-size: 13px; font-weight: 500;">Attendee - Academic Attendance Management System</p>
                        </td>
                    </tr>

                    <!-- Body Content -->
                    <tr>
                        <td style="padding: 32px 28px;">
                            <h2 style="margin: 0 0 16px 0; color: #0f172a; font-size: 18px; font-weight: 600;">Student Account Verification</h2>
                            <p style="margin: 0 0 14px 0; font-size: 14px; line-height: 1.6; color: #334155;">
                                Hello <strong>{{ $name ?? 'Student' }}</strong>,
                            </p>
                            <p style="margin: 0 0 20px 0; font-size: 14px; line-height: 1.6; color: #334155;">
                                Thank you for registering your device with the DeKUT Attendee system. To activate your account and verify your institutional student email, please enter the one-time verification code below in the Attendee mobile app:
                            </p>

                            <!-- OTP Code Box -->
                            <table border="0" cellpadding="0" cellspacing="0" width="100%" style="margin: 24px 0;">
                                <tr>
                                    <td align="center" style="background-color: #f8fafc; border: 2px solid #2563eb; border-radius: 8px; padding: 20px;">
                                        <div style="font-size: 12px; font-weight: 600; text-transform: uppercase; color: #64748b; letter-spacing: 1px; margin-bottom: 6px;">Your 6-Digit Verification Code</div>
                                        <div style="font-family: 'Courier New', Courier, monospace; font-size: 34px; font-weight: 800; letter-spacing: 8px; color: #1d4ed8;">{{ $code }}</div>
                                        <div style="font-size: 11px; color: #94a3b8; margin-top: 8px;">Valid for 15 minutes • Do not share this code with anyone</div>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin: 0 0 12px 0; font-size: 13px; line-height: 1.6; color: #64748b;">
                                Once verified, your account will automatically be mapped to your enrolled semester units for attendance tracking.
                            </p>
                            <p style="margin: 0 0 0 0; font-size: 13px; line-height: 1.6; color: #64748b;">
                                If you did not initiate this registration request, please disregard this email or notify the ICT Directorate.
                            </p>
                        </td>
                    </tr>

                    <!-- Institutional Footer -->
                    <tr>
                        <td style="background-color: #f8fafc; padding: 20px 24px; border-top: 1px solid #e2e8f0; text-align: center;">
                            <p style="margin: 0 0 4px 0; font-size: 11px; color: #64748b; font-weight: 600;">Dedan Kimathi University of Technology (DeKUT)</p>
                            <p style="margin: 0 0 4px 0; font-size: 11px; color: #94a3b8;">Private Bag - 10143, Dedan Kimathi, Nyeri, Kenya</p>
                            <p style="margin: 0; font-size: 11px; color: #94a3b8;">This is an automated institutional service email. Replies are not monitored.</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
