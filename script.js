// Online Hotel Reservation System
console.log("Hotel JavaScript is working!");

function validateReservation() {
    alert("Calculation function is working!");

    let fullName = document.getElementById("full_name").value;
    let email = document.getElementById("email").value;
    let phone = document.getElementById("phone").value;
    let room = document.getElementById("room").value;
    let checkIn = document.getElementById("check_in").value;
    let checkOut = document.getElementById("check_out").value;

    if (fullName === "") {
        alert("Please enter your full name.");
        return false;
    }

    if (email === "") {
        alert("Please enter your email.");
        return false;
    }

    if (phone === "") {
        alert("Please enter your phone number.");
        return false;
    }

    if (room === "") {
        alert("Please select a room.");
        return false;
    }

    if (checkIn === "") {
        alert("Please select your check-in date.");
        return false;
    }

    if (checkOut === "") {
        alert("Please select your check-out date.");
        return false;
    }

    if (checkOut <= checkIn) {
        alert("Check-out date must be after check-in date.");
        return false;
    }

    alert("Reservation information is valid.");

    return true;
}
function calculateReservationTotal() {

    let room = document.getElementById("room").value;
    let checkIn = document.getElementById("check_in").value;
    let checkOut = document.getElementById("check_out").value;

    if (room === "" || checkIn === "" || checkOut === "") {
        return;
    }

    let startDate = new Date(checkIn);
    let endDate = new Date(checkOut);

    let timeDifference = endDate - startDate;

    let numberOfNights = timeDifference / (1000 * 60 * 60 * 24);

    if (numberOfNights <= 0) {
        document.getElementById("nights").value = "";
        document.getElementById("total").value = "";
        return;
    }

    let pricePerNight = 0;

    if (room === "single") {
        pricePerNight = 25000;
    } else if (room === "double") {
        pricePerNight = 40000;
    } else if (room === "deluxe") {
        pricePerNight = 60000;
    } else if (room === "suite") {
        pricePerNight = 90000;
    }

    let totalPrice = numberOfNights * pricePerNight;

    document.getElementById("nights").value = numberOfNights;

    document.getElementById("total").value =
        totalPrice.toLocaleString() + " RWF";
}
function validateRegistration() {

    let fullName = document.getElementById("full_name").value;
    let email = document.getElementById("email").value;
    let phone = document.getElementById("phone").value;
    let password = document.getElementById("password").value;
    let confirmPassword = document.getElementById("confirm_password").value;

    if (fullName === "") {
        alert("Please enter your full name.");
        return false;
    }

    if (email === "") {
        alert("Please enter your email.");
        return false;
    }

    if (phone === "") {
        alert("Please enter your phone number.");
        return false;
    }

    if (password === "") {
        alert("Please enter a password.");
        return false;
    }

    if (confirmPassword === "") {
        alert("Please confirm your password.");
        return false;
    }

    if (password !== confirmPassword) {
        alert("Passwords do not match.");
        return false;
    }

    alert("Registration information is valid.");

    return true;
}