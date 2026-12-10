
# Online Hotel Reservation System – Test Plan

## Project Information

**Project:** Online Hotel Reservation System  
**Hotel:** Albertum Hotel  
**Student:** Dufitimana Olivier  
**Programme:** Bachelor of Business Information Technology (BBIT)  
**University:** University of Rwanda  
**Project Version:** V6  

## 1. Testing Objective

The purpose of this test plan is to verify that the Online Hotel Reservation System works correctly for guests and administrators. The tests cover successful operations, validation and failure cases, database operations, AJAX/JSON functionality, security features, and email/password-reset functionality.

## 2. Test Environment

- Operating System: Windows 11
- Web Server: XAMPP Apache
- PHP: 8.2.12
- Database: MySQL/MariaDB
- Browser: Google Chrome / Microsoft Edge
- Frontend: HTML5, CSS3 and JavaScript
- Backend: PHP
- Database access: MySQLi and PDO
- Email: PHPMailer with Gmail SMTP

## 3. Test Cases

| Test ID | Feature | Test Action | Expected Result | Actual Result | Status |
|---|---|---|---|---|---|
| T01 | Registration | Register a new guest account with valid information | Guest account is created successfully | Account created successfully | PASS |
| T02 | Login | Log in using valid account credentials | User is authenticated and redirected to the appropriate page | Login worked successfully | PASS |
| T03 | Add Room | Administrator adds a room with valid information | New room is stored in the database and displayed | Room added successfully | PASS |
| T04 | Edit Room | Administrator edits existing room information | Room information is updated successfully | Room updated successfully | PASS |
| T05 | Delete Room | Administrator deletes an eligible room | Room is removed from the database | Room deleted successfully | PASS |
| T06 | Create Reservation | Guest selects an available room and valid check-in/check-out dates | Reservation is created with the correct total | Reservation created successfully | PASS |
| T07 | Invalid Reservation Dates | Guest enters invalid reservation dates | System rejects the request and displays an error | Invalid dates were rejected | PASS |
| T08 | View Reservations | Guest opens the reservation management page | Guest's reservations are displayed | Reservations displayed successfully | PASS |
| T09 | Cancel Reservation | Guest cancels an eligible reservation | Reservation status changes to Cancelled and room becomes available | Cancellation worked successfully | PASS |
| T10 | Delete Cancelled Reservation | Guest deletes a cancelled reservation | Cancelled reservation is permanently removed | Reservation deleted successfully | PASS |
| T11 | AJAX Room Loading | Open the rooms page | Room information is loaded dynamically using JavaScript Fetch | Rooms loaded dynamically | PASS |
| T12 | JSON API | Open the room API endpoint | Endpoint returns valid JSON room information and statuses | JSON returned successfully | PASS |
| T13 | CSRF Protection | Request a CSRF token | System generates a valid CSRF token for protected forms | CSRF token generated successfully | PASS |
| T14 | PDO Prepared Statement | Execute a prepared PDO query for available rooms | Database query executes successfully and returns room data | PDO query worked successfully | PASS |
| T15 | Password Reset / Email | Request a password reset and use the reset process | Reset email is sent and password can be changed | Password reset/email worked successfully | PASS |

## 4. Failure and Validation Testing

The system was also checked for invalid or unsafe input, including:

- Invalid reservation dates
- Check-out date earlier than or equal to check-in date
- Past check-in dates
- Invalid room IDs
- Duplicate registration email
- Unauthorized access to protected pages
- Invalid or missing CSRF tokens on protected operations
- Invalid POST requests
- Invalid room information
- Unauthorized reservation management

The system uses server-side validation and prepared statements to prevent invalid database operations and reduce security risks.

## 5. Security Testing

The following security features were verified:

- Passwords are stored using `password_hash()`.
- Password verification uses `password_verify()`.
- Database queries use prepared statements.
- CSRF tokens are generated for protected operations.
- User output is escaped using `htmlspecialchars()`.
- Session-based authentication is used for protected pages.
- Server-side validation is performed before database operations.
- Unauthorized users are prevented from accessing administrator functions.
- Sensitive email configuration is excluded from GitHub using `.gitignore`.

## 6. AJAX and JSON Testing

The room listing feature was tested using JavaScript Fetch and the PHP JSON API.

**API endpoint:**

`api_rooms.php`

The endpoint returns room information in JSON format. The rooms page uses JavaScript to retrieve the data and dynamically create the room cards.

## 7. Database Testing

The database was tested for:

- Successful connection
- Insert operations
- Update operations
- Delete operations
- Select operations
- Prepared statements
- Primary keys
- Foreign keys
- Reservation and room relationships
- Transaction handling during reservation creation

The database contains separate tables for users, guests, rooms, reservations, and password resets.

## 8. Overall Test Result

A total of **15 test cases** were completed.

**Total Tests:** 15  
**Passed:** 15  
**Failed:** 0  
**Overall Result:** PASS

The testing confirms that the major guest, administrator, reservation, database, AJAX/JSON, security, and email features of the Online Hotel Reservation System are functioning as expected.

## 9. Conclusion

The Online Hotel Reservation System successfully passed the planned functional and validation tests. The system provides guest registration and login, room browsing, reservation creation and management, administrator room management, AJAX/JSON room loading, PDO prepared statements, CSRF protection, output escaping, password security, and email/password-reset functionality.
