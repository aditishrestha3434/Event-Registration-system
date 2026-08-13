<?php
// Step 1: Start the session so the header knows whether someone is logged in
session_start();

$is_logged_in = isset($_SESSION['user_id']);
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Register | SmartEvents</title>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">


<style>

/* =========================
   GLOBAL
========================= */

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'Calibri','Segoe UI',Tahoma,Geneva,Verdana,sans-serif;
}

body{
    background:#24315E;
}


/* =========================
   HEADER
========================= */

header{
    background:rgba(15,23,42,0.97);

    backdrop-filter:blur(12px);
    -webkit-backdrop-filter:blur(12px);

    color:white;

    display:flex;

    justify-content:space-between;

    align-items:center;

    padding:18px 70px;

    position:sticky;

    top:0;

    z-index:1000;

    border-bottom:1px solid rgba(255,255,255,0.08);

    box-shadow:
        0 4px 20px rgba(0,0,0,0.15);
}


/* =========================
   LOGO
========================= */

.logo{
    font-size:26px;

    font-weight:800;

    letter-spacing:-0.5px;

    white-space:nowrap;
}

.logo i{
    margin-right:8px;

    color:#60a5fa;
}


/* =========================
   NAVIGATION
========================= */

header nav a{
    color:white;

    text-decoration:none;

    margin-left:25px;

    font-size:16px;

    transition:.3s;
}

header nav a:hover{
    color:#60a5fa;
}


/* =========================
   CONTAINER
========================= */

.container{
    display:flex;

    justify-content:center;

    align-items:center;

    min-height:calc(100vh - 82px);

    padding:40px 20px;
}


/* =========================
   REGISTER BOX
========================= */

.register-box{
    width:100%;

    max-width:460px;

    background:white;

    border-radius:14px;

    box-shadow:
        0 15px 35px rgba(0,0,0,.1);

    padding:40px;
}

.register-box h2{
    font-size:32px;

    color:#1E3A8A;

    margin-bottom:10px;

    text-align:center;
}

.register-box > p{
    margin-bottom:25px;

    color:gray;

    text-align:center;
}


/* =========================
   INPUT GROUP
========================= */

.input-group{
    margin-bottom:18px;
}

.input-group label{
    display:block;

    margin-bottom:8px;

    font-weight:bold;

    color:#334155;
}

.input-group input{
    width:100%;

    padding:13px;

    border:1px solid #ccc;

    border-radius:8px;

    font-size:15px;

    outline:none;

    transition:.3s;
}

.input-group input:focus{
    border-color:#2563EB;

    box-shadow:
        0 0 0 3px rgba(37,99,235,.10);
}


/* =========================
   INVALID INPUT
========================= */

.input-group input:invalid:not(:placeholder-shown){
    border-color:#ef4444;
}

.input-group input:valid:not(:placeholder-shown){
    border-color:#22c55e;
}


/* =========================
   HINT
========================= */

.input-hint{
    display:block;

    font-size:12px;

    color:#94a3b8;

    margin-top:6px;
}


/* =========================
   PASSWORD
========================= */

.password{
    position:relative;
}

.password input{
    padding-right:45px;
}

.password i{
    position:absolute;

    right:15px;

    top:15px;

    cursor:pointer;

    color:gray;

    transition:.3s;
}

.password i:hover{
    color:#2563EB;
}


/* =========================
   PASSWORD MESSAGE
========================= */

.password-message{
    font-size:12px;

    margin-top:6px;

    color:#ef4444;

    display:none;
}


/* =========================
   BUTTON
========================= */

button{
    width:100%;

    padding:15px;

    background:#2563EB;

    color:white;

    border:none;

    border-radius:8px;

    font-size:17px;

    cursor:pointer;

    transition:.3s;
}

button:hover{
    background:#1E3A8A;

    transform:translateY(-1px);
}


/* =========================
   LOGIN
========================= */

.login{
    text-align:center;

    margin-top:20px;

    color:#475569;
}

.login a{
    color:#2563EB;

    font-weight:bold;

    text-decoration:none;
}

.login a:hover{
    text-decoration:underline;
}


/* =========================
   RESPONSIVE
========================= */

@media(max-width:900px){

    header{
        flex-direction:column;

        gap:15px;

        padding:20px;
    }

    header nav{
        display:flex;

        flex-wrap:wrap;

        justify-content:center;

        gap:5px;
    }

    header nav a{
        margin-left:10px;

        margin-right:10px;
    }

    .register-box{
        padding:28px;
    }

}

</style>

</head>


<body>


<!-- =========================
     HEADER
========================= -->

<header>

    <div class="logo">

        <i class="fa-solid fa-calendar-days"></i>

        SmartEvents

    </div>


    <nav>

        <a href="index.php">
            Home
        </a>

        <a href="event.php">
            Events
        </a>


        <?php if ($is_logged_in): ?>

            <a href="myregistration.php">
                My Registration
            </a>

            <a href="profile.php">
                Profile
            </a>

            <a href="logout.php">
                Logout
            </a>

        <?php else: ?>

            <a href="login.php">
                Login
            </a>

            <a href="registration.php">
                Register
            </a>

        <?php endif; ?>

    </nav>

</header>


<!-- =========================
     REGISTRATION CONTAINER
========================= -->

<div class="container">


    <div class="register-box">


        <h2>Create Account</h2>

        <p>
            Register to continue
        </p>


        <!-- =========================
             PHP ERROR MESSAGES
        ========================= -->

        <?php if (isset($_GET['error']) && $_GET['error'] === 'exists'): ?>

            <p style="
                background:#fee2e2;
                color:#991b1b;
                padding:12px;
                border-radius:8px;
                margin-bottom:18px;
            ">

                An account with that email already exists.
                Try logging in instead.

            </p>


        <?php elseif (isset($_GET['error']) && $_GET['error'] === 'mismatch'): ?>

            <p style="
                background:#fee2e2;
                color:#991b1b;
                padding:12px;
                border-radius:8px;
                margin-bottom:18px;
            ">

                Passwords do not match.
                Please try again.

            </p>


        <?php elseif (isset($_GET['error']) && $_GET['error'] === 'invalidname'): ?>

            <p style="
                background:#fee2e2;
                color:#991b1b;
                padding:12px;
                border-radius:8px;
                margin-bottom:18px;
            ">

                Full name should only contain
                letters and spaces.

            </p>


        <?php elseif (isset($_GET['error']) && $_GET['error'] === 'invalidphone'): ?>

            <p style="
                background:#fee2e2;
                color:#991b1b;
                padding:12px;
                border-radius:8px;
                margin-bottom:18px;
            ">

                Phone number must be exactly 10 digits
                and start with 98 or 97.

            </p>


        <?php elseif (isset($_GET['error']) && $_GET['error'] === 'invalidemail'): ?>

            <p style="
                background:#fee2e2;
                color:#991b1b;
                padding:12px;
                border-radius:8px;
                margin-bottom:18px;
            ">

                Please enter a valid email address.

            </p>


        <?php elseif (isset($_GET['error']) && $_GET['error'] === 'shortpassword'): ?>

            <p style="
                background:#fee2e2;
                color:#991b1b;
                padding:12px;
                border-radius:8px;
                margin-bottom:18px;
            ">

                Password must be at least 6 characters long.

            </p>


        <?php elseif (isset($_GET['error'])): ?>

            <p style="
                background:#fee2e2;
                color:#991b1b;
                padding:12px;
                border-radius:8px;
                margin-bottom:18px;
            ">

                Please fill in all fields correctly.

            </p>

        <?php endif; ?>


        <!-- =========================
             REGISTRATION FORM
        ========================= -->

        <form
            action="signupaction.php"
            method="POST"
            id="registrationForm"
        >


            <!-- FULL NAME -->

            <div class="input-group">

                <label for="fullname">
                    Full Name
                </label>

                <input
                    type="text"
                    id="fullname"
                    name="full_name"
                    placeholder="Enter full name"
                    pattern="[A-Za-z ]+"
                    title="Only letters and spaces are allowed"
                    required
                >

                <small class="input-hint">
                    Only letters and spaces are allowed.
                </small>

            </div>


            <!-- EMAIL -->

            <div class="input-group">

                <label for="email">
                    Email
                </label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter email"
                    title="Enter a valid email address"
                    required
                >

                <small class="input-hint">
                    Example: example@gmail.com
                </small>

            </div>


            <!-- PHONE -->

            <div class="input-group">

                <label for="phone">
                    Phone Number
                </label>

                <input
                    type="text"
                    id="phone"
                    name="phone"
                    placeholder="Phone number"
                    maxlength="10"
                    pattern="^(98|97)[0-9]{8}$"
                    title="Must be 10 digits, starting with 98 or 97"
                    required
                >

                <small class="input-hint">
                    10 digits starting with 98 or 97.
                </small>

            </div>


            <!-- PASSWORD -->

            <div class="input-group">

                <label for="pass">
                    Password
                </label>


                <div class="password">

                    <input
                        type="password"
                        id="pass"
                        name="password"
                        placeholder="Enter password"
                        minlength="6"
                        required
                    >

                    <i
                        class="fa-solid fa-eye"
                        id="passIcon"
                        onclick="showPass('pass','passIcon')"
                    ></i>

                </div>


                <small class="input-hint">
                    Password must contain at least 6 characters.
                </small>

                <div
                    class="password-message"
                    id="passwordMessage"
                >
                    Password must be at least 6 characters.
                </div>

            </div>


            <!-- CONFIRM PASSWORD -->

            <div class="input-group">

                <label for="cpass">
                    Confirm Password
                </label>


                <div class="password">

                    <input
                        type="password"
                        id="cpass"
                        name="confirm_password"
                        placeholder="Confirm password"
                        required
                    >

                    <i
                        class="fa-solid fa-eye"
                        id="cpassIcon"
                        onclick="showPass('cpass','cpassIcon')"
                    ></i>

                </div>


                <div
                    class="password-message"
                    id="confirmMessage"
                >
                    Passwords do not match.
                </div>

            </div>


            <!-- SUBMIT -->

            <button type="submit">

                <i class="fa-solid fa-user-plus"></i>

                Create Account

            </button>


        </form>


        <!-- LOGIN -->

        <div class="login">

            Already have an account?

            <a href="login.php">
                Login
            </a>

        </div>


    </div>

</div>


<!-- =========================
     JAVASCRIPT
========================= -->

<script>


/* =========================
   SHOW / HIDE PASSWORD
========================= */

function showPass(id, iconId){

    const input =
        document.getElementById(id);

    const icon =
        document.getElementById(iconId);


    if(input.type === "password"){

        input.type = "text";

        icon.classList.remove("fa-eye");

        icon.classList.add("fa-eye-slash");

    }

    else{

        input.type = "password";

        icon.classList.remove("fa-eye-slash");

        icon.classList.add("fa-eye");

    }

}


/* =========================
   PHONE VALIDATION
========================= */

document
    .getElementById("phone")
    .addEventListener("input", function(){

        this.value =
            this.value.replace(/[^0-9]/g,'');

    });


/* =========================
   NAME VALIDATION
========================= */

document
    .getElementById("fullname")
    .addEventListener("input", function(){

        this.value =
            this.value.replace(/[^A-Za-z ]/g,'');

    });


/* =========================
   PASSWORD VALIDATION
========================= */

const password =
    document.getElementById("pass");

const confirmPassword =
    document.getElementById("cpass");

const passwordMessage =
    document.getElementById("passwordMessage");

const confirmMessage =
    document.getElementById("confirmMessage");


password.addEventListener("input", function(){

    if(password.value.length > 0 &&
       password.value.length < 6){

        password.style.borderColor =
            "#ef4444";

        passwordMessage.style.display =
            "block";

    }

    else if(password.value.length >= 6){

        password.style.borderColor =
            "#22c55e";

        passwordMessage.style.display =
            "none";

    }

    else{

        password.style.borderColor =
            "#ccc";

        passwordMessage.style.display =
            "none";

    }

});


/* =========================
   CONFIRM PASSWORD
========================= */

confirmPassword.addEventListener("input", function(){

    if(
        confirmPassword.value.length > 0 &&
        confirmPassword.value !== password.value
    ){

        confirmPassword.style.borderColor =
            "#ef4444";

        confirmMessage.style.display =
            "block";

    }

    else if(
        confirmPassword.value.length > 0 &&
        confirmPassword.value === password.value
    ){

        confirmPassword.style.borderColor =
            "#22c55e";

        confirmMessage.style.display =
            "none";

    }

    else{

        confirmPassword.style.borderColor =
            "#ccc";

        confirmMessage.style.display =
            "none";

    }

});


/* =========================
   FORM SUBMIT VALIDATION
========================= */

document
    .getElementById("registrationForm")
    .addEventListener("submit", function(event){


        /* EMAIL */

        const email =
            document.getElementById("email");

        const emailPattern =
            /^[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}$/;


        if(!emailPattern.test(email.value.trim())){

            event.preventDefault();

            alert(
                "Please enter a valid email address."
            );

            email.focus();

            return;

        }


        /* PASSWORD */

        if(password.value.length < 6){

            event.preventDefault();

            alert(
                "Password must be at least 6 characters long."
            );

            password.focus();

            return;

        }


        /* CONFIRM PASSWORD */

        if(password.value !== confirmPassword.value){

            event.preventDefault();

            alert(
                "Passwords do not match."
            );

            confirmPassword.focus();

            return;

        }

    });

</script>


</body>

</html>