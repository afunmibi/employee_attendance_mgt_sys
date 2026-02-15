# Visual Design Guide - Employee Attendance Management System

## Dashboard Layout Overview

### Admin Dashboard Structure
```
┌─────────────────────────────────────────────────────────────────────────┐
│  Navbar (Gradient: Purple → Dark Purple)                               │
│  • Logo | Breadcrumb | Search | Notifications | User Menu              │
├──────────────┬──────────────────────────────────────────────────────────┤
│              │                                                          │
│  Sidebar     │  Welcome Banner (Gradient Background)                    │
│  • Dashboard │  "Welcome back, Admin! Here's your summary for today"   │
│  • Employees │                                                          │
│  • Mark      │  ┌──────────┬──────────┬──────────┬──────────┐          │
│    Attendance│  │ Total    │ Present  │ Absent   │ Pending  │          │
│  • Leaves    │  │Employees │ (green)  │  (red)   │ Leaves   │          │
│  • Reports   │  │          │          │          │(orange)  │          │
│              │  └──────────┴──────────┴──────────┴──────────┘          │
│  ----        │                                                          │
│  • Profile   │  ┌──────────────────────┬──────────────────────┐        │
│  • Settings  │  │ Department Chart     │ Monthly Trend Chart  │        │
│  • Logout    │  │ (Bar Chart)          │ (Line Chart)         │        │
│              │  └──────────────────────┴──────────────────────┘        │
│              │                                                          │
│              │  ┌────────────────────────────────┐  ┌─────────────┐   │
│              │  │ Today's Attendance Check-ins   │  │ Pending     │   │
│              │  │ (Table with 8 recent entries) │  │ Leaves      │   │
│              │  │                                │  │ (List with  │   │
│              │  │ Employee | Dept | CheckIn      │  │  5 items)   │   │
│              │  │ ─────────────────────────────  │  │             │   │
│              │  │ [Table rows...]                │  │ [Leave list]│   │
│              │  └────────────────────────────────┘  └─────────────┘   │
│              │                                                          │
│              │  Quick Actions (4 buttons in grid)                      │
│              │  ┌──────────┬──────────┬──────────┬──────────┐         │
│              │  │ Mark     │ Add      │Generate  │ Manage   │         │
│              │  │Attendance│Employee  │ Reports  │ Leaves   │         │
│              │  └──────────┴──────────┴──────────┴──────────┘         │
│              │                                                          │
└──────────────┴──────────────────────────────────────────────────────────┘
```

### Employee Dashboard Structure
```
┌─────────────────────────────────────────────────────────────────────────┐
│  Navbar (Same as Admin)                                                 │
├──────────────┬──────────────────────────────────────────────────────────┤
│              │                                                          │
│  Sidebar     │  Welcome Banner (Gradient: Purple → Pink)               │
│  • Dashboard │  "Welcome back, John! Stay on track with your schedule" │
│  • Check In  │                                                          │
│  • Attendance│  ┌──────────┬──────────┬──────────┬──────────┐          │
│    History   │  │  Today's │ Present  │ Absent   │  Leave   │          │
│  • Leave     │  │  Status  │  Days    │  Days    │ Requests │          │
│    Request   │  │(Icon+Text│(green #) │(red #)   │(orange #)│         │
│              │  └──────────┴──────────┴──────────┴──────────┘          │
│  ----        │                                                          │
│  • Profile   │  ┌────────────────────────────────┐  ┌─────────────┐   │
│  • Settings  │  │ Recent Attendance (Last 7 Days)│  │ My Leave    │   │
│  • Logout    │  │                                │  │ Requests    │   │
│              │  │ Date | CheckIn | CheckOut      │  │             │   │
│              │  │ ─────────────────────────────  │  │ [Date Range]│   │
│              │  │ [7 rows...]                    │  │ Status      │   │
│              │  └────────────────────────────────┘  │ [Pending]   │   │
│              │                                        │ [Approved]  │   │
│              │                                        │ [Rejected]  │   │
│              │  Quick Actions (4 buttons in grid)    └─────────────┘   │
│              │  ┌──────────┬──────────┬──────────┬──────────┐         │
│              │  │ Check    │ View     │Request   │ My       │         │
│              │  │In/Out    │ History  │ Leave    │ Profile  │         │
│              │  └──────────┴──────────┴──────────┴──────────┘         │
│              │                                                          │
└──────────────┴──────────────────────────────────────────────────────────┘
```

## Color Coding System

### Status Badges
```
┌─────────────┬──────────────────────┬─────────────┐
│ Status      │ Background Color     │ Text Color  │
├─────────────┼──────────────────────┼─────────────┤
│ Present     │ Light Green (#10B981)│ Green       │
│ Late        │ Light Orange (#F59E0B)│ Orange     │
│ Absent      │ Light Red (#EF4444)  │ Red         │
│ Half-day    │ Light Blue (#3B82F6) │ Blue        │
│ On Leave    │ Light Purple (#8B5CF6)│ Purple     │
│ Pending     │ Light Orange (#F59E0B)│ Orange     │
│ Approved    │ Light Green (#10B981)│ Green       │
│ Rejected    │ Light Red (#EF4444)  │ Red         │
└─────────────┴──────────────────────┴─────────────┘
```

### Icon Colors
```
Total Employees     → Purple (#4F46E5)
Present Today       → Green (#10B981)
Absent Today        → Red (#EF4444)
Late Today          → Orange (#F59E0B)
Pending Leaves      → Orange (#F59E0B)
Leave Requests      → Blue (#3B82F6)
History             → Blue (#3B82F6)
Actions             → Primary Purple (#4F46E5)
```

## Component Styles

### Stat Cards
```
┌────────────────────────────┐
│ Label: "Total Employees"   │
│ Value: "42"         [Icon] │
│ Subtext: "Active now"      │
└────────────────────────────┘
- Border-radius: 12px
- Padding: 20px
- Shadow: Elevated with hover effect
- Hover: Lift animation (-4px), enhanced shadow
```

### Data Tables
```
┌─────┬────────┬──────────┬────────────┐
│ ID  │ Name   │ Status   │ Time       │
├─────┼────────┼──────────┼────────────┤
│ 001 │ John   │ [Green]  │ 09:15 AM   │
│ 002 │ Jane   │ [Orange] │ 09:45 AM   │
│ 003 │ Bob    │ [Red]    │ Absent     │
└─────┴────────┴──────────┴────────────┘
- Header: Light background with uppercase text
- Rows: Alternating backgrounds, hover highlight
- Pagination: Below table with navigation
- Search: Above table with icon
```

### Buttons
```
Primary Button:
┌──────────────────────────┐
│ [Icon] Button Text       │ (Purple background)
└──────────────────────────┘
Padding: 15px 40px | Border-radius: 8px
Hover: Darker purple, lift effect, shadow

Secondary Button:
┌──────────────────────────┐
│ [Icon] Button Text       │ (Outline style)
└──────────────────────────┘
Outline with purple border | Fills on hover
```

### Quick Action Cards
```
┌────────────────────────────┐
│                            │
│  [Large Icon - 2rem]       │
│                            │
│  Action Label              │
│  (Small text centered)     │
│                            │
└────────────────────────────┘
- 4 per row on desktop
- 2 per row on tablet
- 1 per row on mobile
- Min height: 120px
- Hover: Lift with shadow
```

## Responsive Breakpoints

```
Desktop (>1024px):
  - Sidebar: Fixed, 250px width
  - Cards: 4 columns for stats
  - Tables: Full width with horizontal scroll

Tablet (768px - 1024px):
  - Sidebar: Fixed, 200px width
  - Cards: 2 columns for stats
  - Tables: Responsive font size

Mobile (<768px):
  - Sidebar: Collapsible (hamburger menu)
  - Cards: Full width, stacked
  - Tables: Horizontal scroll with sticky header
  - Buttons: Full width
  - Quick actions: 1 column
```

## Navigation Flow

```
Login Page (auth/login.php)
    ↓
    ├─→ Admin (requireRole('admin'))
    │    ├─→ admin/dashboard.php (default)
    │    ├─→ admin/employees.php
    │    ├─→ admin/mark_attendance.php
    │    ├─→ admin/leave_management.php
    │    └─→ admin/reports.php
    │
    ├─→ Manager (hasRole('manager'))
    │    └─→ [Same as Admin]
    │
    └─→ Employee (hasRole('employee'))
         ├─→ employee/dashboard.php (default)
         ├─→ employee/checkin.php
         ├─→ employee/attendance_history.php
         ├─→ employee/leave_request.php
         └─→ profile.php
```

## Typography

```
Headings:
  H1: 2.5rem | Font-weight: 700 | Color: Primary text
  H2: 2rem   | Font-weight: 700 | Color: Primary text
  H3: 1.5rem | Font-weight: 600 | Color: Primary text
  H4: 1.25rem| Font-weight: 600 | Color: Primary text
  H5: 1rem   | Font-weight: 600 | Color: Primary text
  H6: 0.875rem| Font-weight: 600 | Color: Primary text

Body Text:
  Regular: 1rem | Font-weight: 400 | Color: #374151
  Small: 0.875rem | Font-weight: 400 | Color: #6B7280
  Labels: 0.75rem | Font-weight: 600 | Uppercase

Font Family: Inter, -apple-system, Segoe UI, Roboto
```

## Shadows & Elevation

```
No Shadow (elevation 0): No shadow
Small Shadow (elevation 1): 0 1px 3px rgba(0,0,0,0.1)
Medium Shadow (elevation 2): 0 4px 12px rgba(0,0,0,0.15)
Large Shadow (elevation 3): 0 10px 30px rgba(0,0,0,0.2)
Extra Large Shadow (elevation 4): 0 20px 50px rgba(0,0,0,0.25)
```

## Animation & Transitions

```
Card Hover: 300ms ease-in-out (lift + shadow)
Button Hover: 200ms ease (color + shadow)
Form Focus: 200ms ease (border + shadow)
Modal Open: 300ms fade + slide
Page Load: 300ms fade-in animation
```

---

**Design System Version:** 1.0  
**Last Updated:** February 15, 2026
