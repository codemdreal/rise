# Resend Mail plugin

Adds **Resend** as an email protocol in the CRM, next to Mail / SMTP / Microsoft Outlook / Gmail API.

## Setup

1. Activate the plugin: Settings > Plugins > Resend Mail > Activate.
2. Go to Settings > Email, choose **Resend** in the Email protocol dropdown.
3. Paste your Resend API key (from resend.com/api-keys) into **Resend API Key**.
4. Set the Resend sender: **Resend From Name**, **Resend From Address** (must be on a domain verified in Resend), and optionally **Resend Reply-To**. If left blank, the normal sender above is used.
5. Optionally fill "Send test mail to" and Save — the test mail goes through Resend.

The same fields exist under Settings > Tickets > Email settings with their own key/sender for ticket mail.

## Notes

- The API key is stored encrypted and is never shown back (the field shows `******` once saved). Clear the field and Save to remove it.
- SMTP settings are not deleted. Switch the protocol back to SMTP any time and mail goes through SMTP again.
- Every CRM mail uses `send_app_mail()`, so invitations, notifications, leave mail, invoices and tickets all route through the selected protocol. Attachments, CC/BCC, reply-to and thread headers are passed to the Resend API.
