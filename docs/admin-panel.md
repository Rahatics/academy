# Admin Panel Documentation

## Accessing the Admin Panel

The admin panel can be accessed at `/admin` route. For example:
```
http://localhost:8000/admin
```

Currently, there is no authentication system for the admin panel. In a production environment, you should implement proper authentication.

## Admin Routes

- `/admin/dashboard` - Admin dashboard with statistics
- `/admin/applications` - List of all applications
- `/admin/applications/{id}` - View details of a specific application
- `/admin/applications/{id}/status` - Update application status (PUT request)

## Dashboard

The admin dashboard shows:
- Total number of applications
- Number of pending applications
- Number of accepted applications
- Number of rejected applications
- Recent applications (last 5)

## Application Management

### Viewing Applications

The applications list shows:
- Application ID
- Applicant name
- Email
- Phone
- Status
- Application date
- Action button to view details

### Application Details

When viewing an application, you can see:
- Personal information (name, email, phone, address, date of birth, occupation)
- Application information (status, application date, update date, reference)
- Skills
- Previous experience
- Motivation for joining
- Status update form

### Updating Application Status

You can update an application's status using the dropdown and update button:
- Pending
- Reviewed
- Interview
- Accepted
- Rejected

## Navigation

The admin panel has a navigation menu with:
- Dashboard link
- Applications link
- Link to return to the public website

## Design

The admin panel uses the same design as the public website with:
- Bootstrap 5
- Hind Siliguri font for Bengali text
- Responsive layout
- Consistent color scheme

## Security

Currently, the admin panel has no authentication. For production use, you should:
1. Implement user authentication
2. Add middleware to protect admin routes
3. Implement proper authorization checks
4. Add CSRF protection (already included in Laravel)
5. Sanitize all user inputs

## Future Improvements

1. User authentication system
2. Role-based access control
3. Application search and filtering
4. Export functionality for applications
5. Email notifications
6. Activity logs
7. Settings management

## Form Builder Keyboard Shortcuts

The form builder now supports productivity-focused keyboard shortcuts:

| Shortcut | Action |
|----------|--------|
| Ctrl+S / Cmd+S | Save form |
| Ctrl+P / Cmd+P | Preview form |
| Ctrl+Shift+T | Apply admission template (replaces elements) |
| Alt+↑ / Alt+↓ | Move selected field up / down |
| Ctrl+D | Duplicate selected field |
| Ctrl+R | Toggle required flag |
| Delete / Backspace | Delete selected field |
| Enter | Edit selected field |
| ? (Shift+/) | Toggle shortcuts help overlay |

Notes:
1. Select a field first by clicking it to use movement / duplication / edit shortcuts.
2. While typing inside an input, destructive shortcuts (delete / duplicate) are ignored to prevent accidents.
3. The help overlay can be toggled via the keyboard or the keyboard icon button in the form builder header.
