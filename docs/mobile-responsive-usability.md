# Requirements Document

## Introduction

This spec addresses mobile responsiveness and usability improvements across all three areas of the Penginapan Kelapa Sawit booking website (Public, Member, Admin). After a thorough code audit of all Blade view files, layouts, and components, several gaps were identified where the mobile experience falls short of the standard already established by the most well-implemented pages. The goal is to bring every page up to the same responsive quality level, ensuring the website is easy to use on all phone sizes.

The project already has a solid mobile-first foundation: viewport meta tags, responsive layouts with Tailwind CSS, Alpine.js-powered mobile navigation (drawer for public/admin, bottom nav for member), and many pages already use the desktop-table + mobile-card pattern. This spec focuses on closing the remaining gaps rather than rebuilding from scratch.

## Glossary

- **Mobile_Card_View**: An alternative to desktop `<table>` layout where tabular data is rendered as stacked cards on mobile screens, hiding the table and showing a `md:hidden` card list
- **Desktop_Table_View**: The standard `<table>` element used on desktop screens, shown via `hidden md:block` pattern
- **Touch_Target**: The clickable/tappable area of an interactive element, minimum 44×44px per WCAG 2.5.5 guidelines
- **Hover_Interaction**: UI behavior triggered by mouse hover (`hover:`, `group-hover:`), which has no equivalent on touch devices
- **Horizontal_Scroll**: When page content exceeds viewport width, forcing horizontal scrolling — a poor mobile UX pattern
- **Safe_Area**: Device-specific padding for notches/home indicators, handled via `env(safe-area-inset-bottom)`
- **Bottom_Nav**: Fixed bottom navigation bar for mobile, already implemented in member and admin layouts
- **Sticky_Action_Bar**: A fixed bottom action area for primary actions on mobile (already used in admin bookings show)
- **Agenda_View**: The mobile-first card-based calendar view already implemented as one of three calendar modes
- **Alpine_Store**: The `mobileNav` Alpine.js store managing the public layout mobile drawer state

## Requirements

### Requirement 1: Member Points Transaction History Mobile Layout

**User Story:** As a member viewing my loyalty points on a phone, I want the transaction history to display as readable cards instead of a cramped table, so that I can see my point transactions without horizontal scrolling.

#### Acceptance Criteria

1. WHILE the viewport width is below the `md` breakpoint (768px), THE Member_Points_View SHALL display the transaction history as stacked cards instead of a `<table>` element
2. THE Member_Points_View SHALL hide the desktop `<table>` on mobile screens using the `hidden md:block` pattern
3. WHILE displaying transaction cards on mobile, THE Member_Points_View SHALL show the transaction date, type badge, description, points change, and running balance for each transaction in a readable card layout
4. WHEN the transaction points value is positive, THE Member_Points_View SHALL display the points in green with a plus sign prefix
5. WHEN the transaction points value is negative, THE Member_Points_View SHALL display the points in red
6. THE Member_Points_View SHALL display the same empty state message as the desktop table when no transactions exist

### Requirement 2: Admin Reports Mobile Card Layouts

**User Story:** As an admin checking revenue and occupancy reports on a phone, I want report data displayed as cards instead of horizontally-scrolling tables, so that I can read the data without scrolling sideways.

#### Acceptance Criteria

1. WHILE the viewport width is below the `md` breakpoint, THE Admin_Reports_View SHALL display report data tables as stacked cards instead of `<table>` elements
2. THE Admin_Reports_View SHALL apply the `hidden md:block` pattern to existing report tables for the revenue report (source breakdown table)
3. WHILE displaying revenue source data on mobile, THE Admin_Reports_View SHALL show the source name, booking count, and total revenue in a card with labeled fields
4. THE Admin_Reports_View SHALL apply the same mobile card pattern to the occupancy report, profit report, and booking sources report tables
5. WHEN no data exists for the selected period, THE Admin_Reports_View SHALL display an appropriate empty state message in both desktop and mobile views

### Requirement 3: Admin Calendar Mobile Guidance and View Defaults

**User Story:** As an admin using the calendar on a phone, I want the calendar to default to the mobile-friendly Agenda view and provide clear guidance when switching to week or month views, so that I do not get stuck in a hard-to-use horizontal scroll layout.

#### Acceptance Criteria

1. WHEN the calendar page loads on a viewport below the `md` breakpoint, THE Admin_Calendar_View SHALL default to the `agenda` view mode
2. WHEN a mobile user switches to the `week` or `month` view mode, THE Admin_Calendar_View SHALL display an informational notice that the Agenda view is recommended for mobile devices
3. THE Admin_Calendar_View SHALL preserve the user's manually selected view mode during the current session even after page reloads within the same browser tab
4. WHILE in the `week` view on mobile, THE Admin_Calendar_View SHALL ensure the horizontal scroll container has visible scroll indicators and the room name column remains visible during horizontal scroll
5. WHILE in the `month` view on mobile, THE Admin_Calendar_View SHALL ensure the sticky left column (room names) and sticky top row (dates) remain functional during both horizontal and vertical scroll

### Requirement 4: Touch Target Size Compliance

**User Story:** As a mobile user interacting with buttons and links across all areas, I want all tappable elements to be at least 44×44 pixels, so that I can tap accurately without mis-tapping adjacent elements.

#### Acceptance Criteria

1. WHEN rendered on any screen size, THE Interactive_Elements SHALL have a minimum touch target area of 44×44 pixels for all primary action buttons, navigation links, and form submission buttons
2. WHEN rendered on mobile, THE Admin_Table_Actions (Edit, Hapus, Activate, Detail links) SHALL use a minimum tap area of 44px height by wrapping text links in adequately padded tap targets
3. WHEN rendered on mobile, THE Member_Navigation_Bar items SHALL maintain the existing 64px height (`h-16`) to ensure comfortable tap targets
4. WHEN rendered on mobile, THE Admin_Bottom_Nav items SHALL maintain the existing 56px height (`h-14`) with centered icons and labels
5. THE Form_Inputs across all areas SHALL maintain a minimum input height of 40px (`py-2.5` or greater) to ensure comfortable touch interaction

### Requirement 5: Hover Interaction Mobile Alternatives

**User Story:** As a mobile user browsing room types and galleries, I want carousel controls and overlay information to be accessible via tap, so that I am not dependent on hover interactions that do not exist on touch devices.

#### Acceptance Criteria

1. WHEN viewing room type cards on the rooms index page on a touch device, THE Room_Card_Carousel SHALL display carousel navigation controls visible by default (not only on `group-hover`)
2. WHEN viewing the public gallery grid on a touch device, THE Gallery_Grid SHALL display the "Ketuk untuk perbesar" hint text visible by default on mobile (not only on `group-hover`)
3. WHEN a mobile user taps a gallery image, THE Gallery_Lightbox SHALL open as it currently does, with swipe navigation already implemented
4. WHEN viewing admin booking table rows on mobile, THE Admin_Booking_Cards SHALL display status and payment information without requiring hover, as the mobile card layout already shows this information

### Requirement 6: Admin Settings Mobile Layout

**User Story:** As an admin managing settings on a phone, I want the settings form to use a card-based layout with properly sized inputs and visible group navigation, so that I can configure settings comfortably on mobile.

#### Acceptance Criteria

1. WHILE the viewport width is below the `md` breakpoint, THE Admin_Settings_View SHALL display the settings form in a full-width card with adequate padding (`p-4` or greater)
2. THE Admin_Settings_View SHALL display all form inputs at full width (`w-full`) with a minimum input height of 40px on all screen sizes
3. WHEN multiple setting groups exist, THE Admin_Settings_View SHALL display group navigation as a horizontal scrollable chip bar on mobile, allowing the admin to switch between setting groups
4. THE Admin_Settings_View SHALL use the `<x-loading-button>` component for the save button to provide visual feedback during submission on mobile

### Requirement 7: Consistent Mobile Card Pattern Across Remaining Admin Pages

**User Story:** As an admin managing content on a phone, I want all admin index pages to use the same desktop-table + mobile-card pattern, so that I have a consistent browsing experience regardless of which admin section I am in.

#### Acceptance Criteria

1. THE Admin_Contact_Messages_Index SHALL display contact messages as mobile cards on screens below `md` breakpoint, following the same `hidden md:block` + `md:hidden` pattern used in admin bookings index
2. THE Admin_Reviews_Index SHALL display reviews as mobile cards on screens below `md` breakpoint
3. THE Admin_Booking_Changes_Index SHALL display booking change requests as mobile cards on screens below `md` breakpoint
4. THE Admin_Galleries_Index SHALL display gallery items in a responsive grid that adapts column count based on viewport width
5. THE Admin_Rate_Overrides_Index SHALL display rate overrides as mobile cards on screens below `md` breakpoint
6. THE Admin_Room_Blocks_Index SHALL display room blocks as mobile cards on screens below `md` breakpoint
7. THE Admin_Policies_Index SHALL display policy versions as mobile cards on screens below `md` breakpoint
8. THE Admin_FAQs_Index SHALL display FAQs as mobile cards on screens below `md` breakpoint
9. THE Admin_Nearby_Places_Index SHALL display nearby places as mobile cards on screens below `md` breakpoint
10. THE Admin_Facilities_Index SHALL display facilities as mobile cards on screens below `md` breakpoint
11. THE Admin_Addons_Index SHALL display addons as mobile cards on screens below `md` breakpoint
12. THE Admin_Rooms_Index SHALL display rooms as mobile cards on screens below `md` breakpoint

### Requirement 8: Member Booking Detail Mobile Layout

**User Story:** As a member viewing booking details on a phone, I want the booking information laid out in a single-column card format, so that I can read all details without horizontal scrolling.

#### Acceptance Criteria

1. WHILE the viewport width is below the `lg` breakpoint, THE Member_Booking_Show_View SHALL display the booking detail layout in a single-column stack (flex-col) instead of the two-column desktop layout
2. WHEN displaying the price summary on mobile, THE Member_Booking_Show_View SHALL ensure the total price and action buttons are in a vertically stacked layout
3. WHEN displaying night-by-night price breakdown on mobile, THE Member_Booking_Show_View SHALL show each night's price as a row with date on the left and price on the right, wrapping text if the date label is too long
4. WHEN the booking status is `pending_payment`, THE Member_Booking_Show_View SHALL display the "Bayar Sekarang" and "Batalkan" buttons as full-width stacked buttons on mobile

### Requirement 9: Member Booking Change Page Mobile Form

**User Story:** As a member requesting a booking change on a phone, I want the change form to be easy to fill out with properly sized inputs and a clear summary, so that I can submit the request without difficulty.

#### Acceptance Criteria

1. WHILE the viewport width is below the `md` breakpoint, THE Member_Booking_Change_View SHALL display the change request form in a single-column layout
2. THE Member_Booking_Change_View SHALL display the change preview summary in a card above or below the form, adapting to mobile width
3. WHEN displaying date inputs on mobile, THE Member_Booking_Change_View SHALL use native HTML5 date pickers (`type="date"`) which provide mobile-optimized picker UI
4. THE Member_Booking_Change_View SHALL use the `<x-loading-button>` component for form submission to provide visual feedback during processing

### Requirement 10: Admin Booking Create Form Mobile Layout

**User Story:** As an admin creating a manual booking on a phone, I want the booking form to be organized in logical sections with mobile-friendly inputs, so that I can complete the booking without confusion.

#### Acceptance Criteria

1. WHILE the viewport width is below the `md` breakpoint, THE Admin_Booking_Create_View SHALL display all form fields in a single-column layout
2. THE Admin_Booking_Create_View SHALL group related form fields into labeled card sections (Guest Info, Stay Details, Room Selection, Pricing) with visual separation
3. WHEN displaying room type and room selection on mobile, THE Admin_Booking_Create_View SHALL use full-width select dropdowns with adequate touch target size
4. THE Admin_Booking_Create_View SHALL use the `<x-loading-button>` component for the submit button, displayed as full-width on mobile

### Requirement 11: Public Page Content Mobile Readability

**User Story:** As a visitor reading informational pages (FAQ, About, Policy, Contact, Location, Nearby Places) on a phone, I want the content to be readable with proper spacing and font sizes, so that I do not strain my eyes.

#### Acceptance Criteria

1. WHEN displaying text content on mobile, THE Public_Info_Pages SHALL use a minimum body text size of `text-sm` (14px) for paragraph content
2. WHEN displaying lists or structured content on mobile, THE Public_Info_Pages SHALL maintain adequate line spacing (`leading-relaxed` or greater) for readability
3. WHEN displaying the FAQ page on mobile, THE Public_FAQ_View SHALL use an accordion or collapsible section pattern that allows tapping to expand/collapse individual questions
4. WHEN displaying the Contact page form on mobile, THE Public_Contact_View SHALL display all form inputs at full width with adequate touch targets
5. WHEN displaying the Nearby Places page on mobile, THE Public_Nearby_Places_View SHALL display place cards in a single-column grid on mobile, expanding to multi-column on larger screens
6. WHEN displaying the Location page on mobile, THE Public_Location_View SHALL display the map embed at full width with a minimum height of 300px, and any address/directions text in a readable single-column layout

### Requirement 12: Error Pages Mobile Responsiveness

**User Story:** As a user encountering an error (404, 403, 429, 500, 503) on a phone, I want the error page to be readable and provide clear navigation options, so that I can find my way back to a working page.

#### Acceptance Criteria

1. THE Error_Pages (403, 404, 419, 429, 500, 503) SHALL be responsive with centered content, adequate padding, and readable font sizes on all screen widths
2. THE Error_Pages SHALL display a prominent "Kembali ke Beranda" button that is full-width on mobile with a minimum height of 44px
3. WHEN the error is 429 (Too Many Requests), THE Error_Page SHALL display a clear message about rate limiting and suggest waiting before retrying
4. THE Error_Pages SHALL not cause horizontal scroll on any viewport width from 320px and above

### Requirement 13: Auth Pages Mobile Responsiveness

**User Story:** As a user logging in or registering on a phone, I want the auth forms to be easy to complete with properly sized inputs and clear error messages, so that I can access my account on mobile.

#### Acceptance Criteria

1. THE Auth_Pages (login, register, forgot-password, reset-password, verify-email) SHALL use a max-width container (`max-w-md`) centered on screen, already implemented for login
2. THE Auth_Pages SHALL display all form inputs at full width with a minimum height of 40px (`py-2.5` or greater)
3. WHEN displaying validation errors on mobile, THE Auth_Pages SHALL show error messages inline below each field using the `<x-form-error>` component
4. THE Auth_Pages SHALL display the Google OAuth login button at full width on mobile with adequate touch target height
5. WHEN displaying the register form on mobile, THE Auth_Register_View SHALL stack form fields vertically in a single-column layout

### Requirement 14: Font Size Minimum on Mobile

**User Story:** As a mobile user with visual accessibility needs, I want text content to meet minimum size standards, so that I can read without zooming.

#### Acceptance Criteria

1. WHEN displaying body text content on mobile, THE Application_Views SHALL use a minimum font size of `text-xs` (12px) for labels, captions, and secondary text
2. WHEN displaying primary content text on mobile, THE Application_Views SHALL use a minimum font size of `text-sm` (14px) for descriptions, card body text, and form labels
3. WHEN displaying interactive labels such as navigation item labels or button text on mobile, THE Application_Views SHALL use a minimum font size of `text-[11px]` only for non-critical supplementary labels (like admin nav section headers and bottom nav labels), and `text-sm` or larger for all primary interactive text
4. THE Status_Badges and status indicators SHALL maintain readable contrast ratios (minimum 4.5:1 for normal text, 3:1 for large text) on all background colors used in the application

### Requirement 15: Horizontal Scroll Prevention

**User Story:** As a mobile user browsing the website, I want pages to never require horizontal scrolling for main content, so that I can navigate naturally with vertical swipes only.

#### Acceptance Criteria

1. WHEN any page renders on a viewport of 320px or wider, THE Application_Layouts SHALL prevent horizontal overflow of the main page content (excluding intentionally scrollable table containers with `overflow-x-auto`)
2. THE Application_Layouts SHALL apply `overflow-x-hidden` to the `body` element on mobile where table containers use `overflow-x-auto` to contain horizontal scroll within the table wrapper only
3. WHEN displaying elements with fixed widths or `min-w-*` classes inside flex/grid containers, THE Application_Views SHALL ensure they do not cause the parent container to exceed viewport width
4. WHEN displaying long unbroken strings (URLs, codes, email addresses), THE Application_Views SHALL use `break-all` or `truncate` utilities to prevent layout overflow

### Requirement 16: Loading and Feedback States on Mobile

**User Story:** As a mobile user performing actions (booking, submitting forms, applying promos), I want clear loading indicators and success/error feedback, so that I know the status of my action even on slower mobile connections.

#### Acceptance Criteria

1. WHEN a form is submitted on mobile, THE Application_Forms SHALL display a loading state on the submit button using the `<x-loading-button>` component or inline loading spinner pattern
2. WHEN a promo code is being validated on the checkout page, THE Checkout_View SHALL display the existing loading spinner and "Memeriksa..." text (already implemented)
3. WHEN a server-side action completes successfully, THE Application_Views SHALL display a success toast notification using the existing `<x-toast>` component
4. WHEN a server-side action fails, THE Application_Views SHALL display an error toast or inline error alert that is visible above the fold on mobile
5. WHEN the page is loading data asynchronously (calendar, room list), THE Application_Views SHALL display skeleton loaders or spinner indicators (already implemented for calendar and room list)
