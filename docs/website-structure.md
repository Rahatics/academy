# Website Structure Documentation

## Overview

The Saimum Shilpigosthi website is a Laravel-based application with both public and admin sections. The website is fully localized in Bengali and follows Islamic cultural values.

## Public Pages

### Home Page (/)
- Hero section with organization name and mission
- Welcome message
- Recent activities
- Important notices
- Contact information

### About Page (/about)
- Organization history
- Mission and vision
- Goals and objectives
- Activities
- Contact information
- Social media links

### Notices Page (/notices)
- List of important notices
- Notice details with dates
- Pagination for multiple notices
- Sample notices for events and membership

### Application Page (/application)
- Online application form
- Personal information fields
- Skills and experience sections
- Motivation statement
- Reference information
- Terms and conditions agreement

### Application Status Page (/application-status)
- Form to check application status
- Search by application ID or email
- Status display with appropriate messages
- Application process explanation

### Contact Page (/contact)
- Contact form
- Organization contact information
- Office hours
- Google Maps integration
- Social media links

### Login Page (/login)
- User login form
- Link to application page for new users

## Admin Panel (/admin/*)

### Dashboard (/admin/dashboard)
- Statistics overview
- Recent applications
- Quick links to important sections

### Applications (/admin/applications)
- List of all applications
- Filtering and sorting options
- Status indicators
- Quick view links

### Application Details (/admin/applications/{id})
- Complete application information
- Status update functionality
- Application history

## Navigation Structure

### Main Navigation (Public)
1. হোম (Home)
2. আমাদের সম্পর্কে (About)
3. নোটিস (Notices)
4. আবেদন (Application)
5. আবেদনের স্ট্যাটাস (Application Status)
6. যোগাযোগ (Contact)
7. সাইন ইন (Login)

### Admin Navigation
1. ড্যাশবোর্ড (Dashboard)
2. আবেদনসমূহ (Applications)
3. ওয়েবসাইটে ফিরে যান (Return to Website)

## Design Elements

### Color Scheme
- Primary: Green (#28a745) - Represents Islamic values
- Secondary: Dark (#343a40) - For headers and footers
- Accent: Blue (#007bff) - For links and buttons

### Typography
- Primary font: Hind Siliguri (Bengali)
- Secondary font: Sans-serif fallback

### Layout
- Responsive design for all devices
- Bootstrap 5 framework
- Consistent header and footer
- Clear navigation
- Accessible color contrast

## Technical Structure

### Controllers
- PageController - Handles all public pages
- ApplicationController - Handles application submissions
- Admin\ApplicationController - Handles admin application management
- Admin\DashboardController - Handles admin dashboard

### Models
- Application - Represents application data

### Services
- ApplicationService - Business logic for applications

### Helpers
- SaimumHelper - Helper functions for organization information

### Views
- Public views in `resources/views/`
- Admin views in `resources/views/admin/`
- Layout templates in `resources/views/layouts/`

### Routes
- Public routes in `routes/web.php`
- Admin routes grouped under `/admin` prefix

### Configuration
- Organization information in `config/saimum.php`

### Database
- Applications table for storing application data
- Laravel default tables for users and authentication

## Features

### Public Features
- Bengali language support
- Responsive design
- Application submission
- Application status checking
- Contact form
- Notice board

### Admin Features
- Dashboard with statistics
- Application management
- Status updates
- Detailed application views

## Localization

The entire website is localized in Bengali:
- All content in Bengali
- Bengali font support
- Bengali date formatting
- Bengali number formatting

## Accessibility

- Semantic HTML structure
- Proper heading hierarchy
- Alt text for images
- Sufficient color contrast
- Responsive design for mobile devices

## Performance

- Optimized asset loading
- Database indexing
- Caching strategies
- Efficient queries

## Security

- CSRF protection
- Input validation
- SQL injection prevention
- XSS prevention
- Secure file permissions

## Maintenance

- Clear code structure
- Comprehensive documentation
- Automated testing
- Version control with Git

## Future Enhancements

1. User authentication system
2. Multi-language support (English/Bengali toggle)
3. Newsletter subscription
4. Event calendar
5. Photo gallery
6. Video gallery
7. Blog/news section
8. Social media integration
9. Donation system
10. Volunteer management