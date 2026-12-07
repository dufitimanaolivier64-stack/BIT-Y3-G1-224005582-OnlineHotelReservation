<?php

/*
|--------------------------------------------------------------------------
| Gmail SMTP Configuration - V5
|--------------------------------------------------------------------------
| Online Hotel Reservation System
|
| IMPORTANT:
| 1. Use the Gmail address where you created the App Password.
| 2. Use the 16-character Gmail App Password.
| 3. Do NOT use your normal Gmail password.
| 4. Do NOT share the App Password publicly.
|--------------------------------------------------------------------------
*/


/* =========================================================
   GMAIL SMTP SERVER
   ========================================================= */

define(
    "SMTP_HOST",
    "smtp.gmail.com"
);

define(
    "SMTP_PORT",
    465
);


/* =========================================================
   GMAIL LOGIN
   =========================================================
   Replace the value below with your actual Gmail address.
   ========================================================= */

define(
    "SMTP_USERNAME",
    "dufitimanaolivier64@gmail.com"
);


/* =========================================================
   GMAIL APP PASSWORD
   =========================================================
   Replace the value below with the 16-character
   App Password created in your Google Account.
   
   Do NOT use your normal Gmail password.
   ========================================================= */

define(
    "SMTP_PASSWORD",
    "ourn aies zxso cfiw"
);


/* =========================================================
   EMAIL SENDER
   =========================================================
   This should be the same Gmail address used above.
   ========================================================= */

define(
    "MAIL_FROM_ADDRESS",
    "dufitimanaolivier64@gmail.com"
);


define(
    "MAIL_FROM_NAME",
    "Online Hotel Reservation System"
);

?>