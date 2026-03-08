<?php
    // Connect to MySQL
    $hn = "localhost";
    $un = "mcuser";
    $pw = "Pa55word";
    $conn = new mysqli($hn, $un, $pw);
    if ($conn->connect_error) die("Fatal Error");

    // Check if database exists and if not create VolunteerInformation database
    $query = "CREATE DATABASE IF NOT EXISTS VolunteerInformation";
    $result = $conn->query($query);
    if (!$result) die("Fatal Error");

    // Use the VolunteerInformation database
    $query = "USE VolunteerInformation";
    $result = $conn->query($query);
    if (!$result) die("Fatal Error");

    // Create the VolunteerInformation table
    $query = "CREATE TABLE IF NOT EXISTS VolunteerInformation(
        VolunteerID INT AUTO_INCREMENT,
        firstName VARCHAR(75),
        lastName VARCHAR(75),
        email VARCHAR(255),
        UNIQUE KEY userInfo (firstName, lastName, email),
        PRIMARY KEY(VolunteerID))";
    $result = $conn->query($query);
    if (!$result) die("Fatal Error");

    // Create the timeShifts table
    $query = "CREATE TABLE IF NOT EXISTS timeShifts(
        shiftID INT AUTO_INCREMENT,
        shiftName VARCHAR(50) UNIQUE,
        startTime TIME,
        endTime TIME,
        PRIMARY KEY(shiftID))";
    $result = $conn->query($query);
    if (!$result) die("Fatal Error");

    // Create the VolunteerSignup table
    $query = "CREATE TABLE IF NOT EXISTS VolunteerSignup(
        SignupID INT AUTO_INCREMENT,
        VolunteerID INT,
        shiftID INT,
        FOREIGN KEY(VolunteerID) REFERENCES VolunteerInformation(VolunteerID),
        FOREIGN KEY(shiftID) REFERENCES timeShifts(shiftID),
        UNIQUE KEY userVolunteerShiftInfo (VolunteerID, shiftID),
        PRIMARY KEY(SignupID))";
    $result = $conn->query($query);
    if (!$result) die("Fatal Error");

    // Insert the time slots into the timeShifts table (INSERT IGNORE prevents duplicates)
    $query = "INSERT IGNORE INTO timeShifts (shiftName, startTime, endTime) VALUES
    ('timeslot1', '02:00:00', '03:30:00'),
    ('timeslot2', '03:30:00', '05:00:00'),
    ('timeslot3', '05:00:00', '06:30:00'),
    ('timeslot4', '06:30:00', '08:00:00'),
    ('timeslot5', '09:30:00', '11:00:00')";
    $result = $conn->query($query);
    if (!$result) die("Fatal Error");

    // Maximum volunteers allowed per time slot
    $maxSlot = 5;

    // Arrays to store slot IDs and their display labels
    $slotIDs  = [1, 2, 3, 4, 5];
    $slotTime = ["2:00 AM - 3:30 AM", "3:30 AM - 5:00 AM", "5:00 AM - 6:30 AM", "6:30 AM - 8:00 AM", "9:30 AM - 11:00 AM"];

    // Initialize variables
    $first       = "";
    $last        = "";
    $email       = "";
    $lengthName  = "";
    $volunteerID = null;
    $clearFields = false;
    $message     = "";

    // ── Process form submission ──────────────────────────────
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $first          = $_POST['firstName'];
        $last           = $_POST['lastName'];
        $email          = $_POST['email'];
        $volunteerShift = $_POST['volunteerShift'];

        // Validate: name must not be only spaces and must contain only letters
        if (strlen(trim($first)) === 0 || strlen(trim($last)) === 0) {
            $lengthName = "Name must not be only spaces, must include a letter.";
        } else if (!preg_match("/^[A-Za-z][A-Za-z\s\'\-]*$/",$first) || !preg_match("/^[A-Za-z][A-Za-z\s\'\-]*$/",$last)) {
            $lengthName = "Name must contain only letters and spaces.";
        }

        // Only proceed if name validation passed
        if ($lengthName === "") {

            // Check if slot is already full BEFORE inserting (fixes 6th user bug)
            $slotCountQuery = $conn->query("SELECT COUNT(*) FROM VolunteerSignup WHERE shiftID='$volunteerShift'");
            $slotCountRow   = $slotCountQuery->fetch_row();
            $slotFull       = ($slotCountRow[0] >= $maxSlot);

            if ($slotFull) {
                $message = "Sorry, that time slot is full. Please select another.";
            } else {

                // Check if volunteer already exists in VolunteerInformation
                $query  = "SELECT VolunteerID FROM VolunteerInformation WHERE firstName='$first' AND lastName='$last' AND email='$email'";
                $result = $conn->query($query);

                if ($result && $result->num_rows > 0) {
                    // Volunteer already exists, get their ID
                    $row         = $result->fetch_assoc();
                    $volunteerID = $row['VolunteerID'];
                } else {
                    // New volunteer — insert into VolunteerInformation
                    $query  = "INSERT INTO VolunteerInformation (firstName, lastName, email) VALUES ('$first', '$last', '$email')";
                    $result = $conn->query($query);
                    if (!$result) die("Fatal Error");
                    $volunteerID = $conn->insert_id;
                }

                // Check if volunteer already signed up for this specific shift (duplicate check)
                $duplicateCheck = $conn->query("SELECT * FROM VolunteerSignup WHERE VolunteerID='$volunteerID' AND shiftID='$volunteerShift'");
                $duplicateEntry = ($duplicateCheck && $duplicateCheck->num_rows > 0);

                if ($duplicateEntry) {
                    // Duplicate registration — do not insert, show message
                    $message = "Duplicate registration not processed. Thanks, " . htmlspecialchars($first) . "!";
                } else {
                    // Insert new signup
                    $query  = "INSERT INTO VolunteerSignup (VolunteerID, shiftID) VALUES ('$volunteerID', '$volunteerShift')";
                    $result = $conn->query($query);
                    if (!$result) die("Fatal Error");

                    $clearFields = true;

                    // Check if this volunteer has signed up for any OTHER shifts previously
                    $multipleShifts = $conn->query("SELECT * FROM VolunteerSignup WHERE VolunteerID='$volunteerID' AND shiftID!='$volunteerShift'");
                    if ($multipleShifts && $multipleShifts->num_rows > 0) {
                        // Volunteer registered for more than one shift
                        $message = "Thank you for being so generous with your time, " . htmlspecialchars($first) . "!";
                    } else {
                        // First time registering
                        $message = "Thank you for registering to volunteer, " . htmlspecialchars($first) . "!";
                    }
                }
            }
        }

        // Clear input fields after successful registration
        if ($clearFields) {
            $first = "";
            $last  = "";
            $email = "";
        }
    }
    // ── END POST processing ──────────────────────────────────

    // Calculate slot counts AFTER processing the form so counts are always up to date
    $takenSlots = [];
    for ($k = 1; $k <= 5; $k++) {
        $query  = "SELECT COUNT(*) FROM VolunteerSignup WHERE shiftID = $k";
        $result = $conn->query($query);
        if ($result) {
            $row              = $result->fetch_row();
            $takenSlots[$k]   = $row[0];
        } else {
            $takenSlots[$k] = 0;
        }
    }

    // Close the database connection
    $conn->close();
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8" />
    <link href="csspagestyling.css" rel="stylesheet"/>
    <title>Registration Page</title>
</head>
<body>
<div class="box">

    <h1>Volunteer Registration</h1>
    <p>
        We appreciate your support for our 5K run to help fight breast cancer.
        You may register for multiple shifts, but each must be a different time slot.
        Duplicate registrations for the same time slot will not be allowed.
        We look forward to seeing you at the event!
    </p>

    <fieldset>
        <form class="userInput" action="<?php echo $_SERVER['PHP_SELF']; ?>" method="post">

            <label for="firstName">First Name:</label>
            <input type="text" id="firstName" name="firstName" required value="<?php echo htmlspecialchars($first); ?>">
            <span class="errorMessage"><?php echo $lengthName; ?></span>

            <label for="lastName">Last Name:</label>
            <input type="text" id="lastName" name="lastName" required value="<?php echo htmlspecialchars($last); ?>">
            <span class="errorMessage"></span>

            <label for="email">Email:</label>
            <input type="email" id="email" name="email" required value="<?php echo htmlspecialchars($email); ?>">
            <span class="errorMessage"></span>

            <label for="volunteerShift">Volunteer Shift:</label>
            <select id="volunteerShift" name="volunteerShift" required>
                <?php
                // Build dropdown — show remaining spots and disable full slots
                for ($i = 0; $i < count($slotIDs); $i++) {
                    $slot      = $slotIDs[$i];
                    $label     = $slotTime[$i];
                    $remaining = $maxSlot - $takenSlots[$slot];
                    $disabled  = ($remaining <= 0) ? "disabled" : "";
                    echo "<option value='$slot' $disabled>$label ($remaining spots left)</option>";
                }
                ?>
            </select>

            <div class="button">
                <input type="submit" value="Register" id="register"/>
            </div>

        </form>
    </fieldset>

    <span class="errorMessageForm"><?php echo $message; ?></span>

</div>
</body>
</html>
