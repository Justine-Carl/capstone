<?php
session_start();
include "db_conn.php"; 

if (!isset($_SESSION['role'])) {
    header("Location: login.php");
    exit();
}

$role = $_SESSION['role'];
$user_id = $_SESSION['id'] ?? 0; 
$username = $_SESSION['username'] ?? 'User';

/* ================= DATABASE CONNECTION CHECK ================= */
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

/* ================= DATABASE FETCHING ================= */

// ADMIN
$admin_query = "SELECT u.full_name, a.grade_level, a.section, a.subject 
                FROM assignments a 
                JOIN users u ON a.teacher_id = u.id";
$admin_result = mysqli_query($conn, $admin_query);
if (!$admin_result) {
    die("Admin Query Failed: " . mysqli_error($conn));
}

// TEACHER
$teacher_query = "SELECT user_id_number, full_name FROM users WHERE role = 'student'";
$teacher_result = mysqli_query($conn, $teacher_query);
if (!$teacher_result) {
    die("Teacher Query Failed: " . mysqli_error($conn));
}

// STUDENT SUBJECTS
$student_subjects_query = "SELECT DISTINCT subject FROM assignments"; 
$subjects_result = mysqli_query($conn, $student_subjects_query);
if (!$subjects_result) {
    die("Subjects Query Failed: " . mysqli_error($conn));
}

// QUIZ
$quiz_query = "SELECT * FROM quizzes ORDER BY start_time DESC";
$quiz_result = mysqli_query($conn, $quiz_query);
if (!$quiz_result) {
    die("Quiz Query Failed: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Smart Track System - Dashboard</title>
<link rel="stylesheet" href="style.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
</head>

<body>

<div class="sidebar">
    <h2>Sparked</h2>
    <nav>
        <a href="dashboard.php" class="active">Dashboard</a>
        
        <?php if ($role == 'admin'): ?>
            <a href="manage_teachers.php">Manage Teachers</a>
            <a href="manage_students.php">Manage Students</a>
        <?php endif; ?>

        <?php if ($role == 'teacher'): ?>
            <a href="archived_students.php">Archived Students</a>
            <a href="assignments.php">Assignments</a>
        <?php endif; ?>

        <a href="settings.php">Settings</a>
        <a href="logout.php" style="margin-top: 50px; border: 1px solid rgba(255,255,255,0.1);">Logout</a>
    </nav>
</div>

<div class="main-content">
<header>
    <h1><?php echo ucfirst($role); ?> Dashboard</h1>
    <div class="user-meta">
        <span>Logged in as: <b><?php echo $username; ?></b></span>
    </div>
</header>

<!-- ================= ADMIN ================= -->
<?php if ($role == 'admin'): ?>
<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px;">

    <div class="content-wrapper">
        <h3>Assign Teacher to Subject</h3>
        <form action="insert_assign.php" method="POST">
            <select name="teacher_id" required>
                <option value="">Select Teacher</option>
                <?php 
                $t_list = mysqli_query($conn, "SELECT id, full_name FROM users WHERE role='teacher'");
                while($t = mysqli_fetch_assoc($t_list)) {
                    echo "<option value='".$t['id']."'>".$t['full_name']."</option>";
                }
                ?>
            </select>
            <input type="text" name="t_grade" placeholder="Grade Level" required>
            <input type="text" name="t_section" placeholder="Section" required>
            <input type="text" name="t_subject" placeholder="Subject" required>
            <button type="submit" class="btn btn-submit" style="margin-top: 15px;">Add Assignment</button>
        </form>
    </div>

    <div class="content-wrapper">
        <h3>Register New Student</h3>
        <form action="insert_student.php" method="POST">
            <input type="text" name="s_id" placeholder="Student ID" required>
            <input type="text" name="s_name" placeholder="Full Name" required>
            <button type="submit" class="btn btn-submit" style="margin-top: 15px;">Register Student</button>
        </form>
    </div>

</div>

<div class="content-wrapper">
<h3>Master List (Current Assignments)</h3>
<table>
<thead>
<tr>
    <th>Teacher</th>
    <th>Grade & Section</th>
    <th>Subject</th>
</tr>
</thead>

<tbody>
<?php if(mysqli_num_rows($admin_result) > 0): ?>
    <?php while($row = mysqli_fetch_assoc($admin_result)): ?>
    <tr>
        <td><?php echo $row['full_name']; ?></td>
        <td><?php echo $row['grade_level'] . " - " . $row['section']; ?></td>
        <td><?php echo $row['subject']; ?></td>
    </tr>
    <?php endwhile; ?>
<?php else: ?>
    <tr>
        <td colspan="3" style="text-align:center; color:gray;">No assignments found</td>
    </tr>
<?php endif; ?>
</tbody>

</table>
</div>
<?php endif; ?>

<!-- ================= TEACHER ================= -->
<?php if ($role == 'teacher'): ?>
<div class="content-wrapper" style="margin-bottom: 30px;">
    <h3>Set Upcoming Quiz</h3>
    <form action="insert_quiz.php" method="POST" style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
        <input type="text" name="q_title" placeholder="Quiz Title" required>
        <input type="text" name="q_subject" placeholder="Subject" required>

        <div>
            <label>Start Time</label>
            <input type="datetime-local" name="q_start" required>
        </div>

        <div>
            <label>End Time</label>
            <input type="datetime-local" name="q_end" required>
        </div>

        <button type="submit" class="btn btn-submit" style="grid-column: span 2;">Post Quiz</button>
    </form>
</div>

<div class="content-wrapper">
<h3>My Students</h3>
<table>
<thead>
<tr>
    <th>RFID ID</th>
    <th>Full Name</th>
    <th>Action</th>
</tr>
</thead>

<tbody>
<?php if(mysqli_num_rows($teacher_result) > 0): ?>
    <?php while($row = mysqli_fetch_assoc($teacher_result)): ?>
    <tr>
        <td><?php echo $row['user_id_number']; ?></td>
        <td><?php echo $row['full_name']; ?></td>
        <td><button class="btn btn-submit" style="padding:5px 15px;">Edit</button></td>
    </tr>
    <?php endwhile; ?>
<?php else: ?>
    <tr>
        <td colspan="3" style="text-align:center; color:gray;">No students found</td>
    </tr>
<?php endif; ?>
</tbody>

</table>
</div>
<?php endif; ?>

<!-- ================= STUDENT ================= -->
<?php if ($role == 'student'): ?>
<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 20px;">

<div class="content-wrapper">
<h3>Enrolled Subjects</h3>
<ul style="list-style:none;">
<?php while($row = mysqli_fetch_assoc($subjects_result)): ?>
<li><?php echo $row['subject']; ?></li>
<?php endwhile; ?>
</ul>
</div>

<div class="content-wrapper">
<h3>Available Quizzes</h3>

<?php if(mysqli_num_rows($quiz_result) > 0): ?>
<?php while($quiz = mysqli_fetch_assoc($quiz_result)): ?>
<div class="quiz-item"
data-start="<?php echo $quiz['start_time']; ?>"
data-end="<?php echo $quiz['end_time']; ?>">

<h4><?php echo $quiz['title']; ?> (<?php echo $quiz['subject']; ?>)</h4>
<p>Status: <span class="status-placeholder">Checking...</span></p>

<button class="btn btn-submit take-quiz-btn" style="display:none;">Start</button>

</div>
<?php endwhile; ?>
<?php else: ?>
<p>No quizzes available</p>
<?php endif; ?>

</div>

</div>
<?php endif; ?>

</div>

<script>
function updateQuizStatus() {
    const quizItems = document.querySelectorAll('.quiz-item');
    const now = new Date();

    quizItems.forEach(item => {
        const start = new Date(item.dataset.start);
        const end = new Date(item.dataset.end);
        const status = item.querySelector('.status-placeholder');
        const btn = item.querySelector('.take-quiz-btn');

        if (now < start) {
            status.innerHTML = "Incoming";
            btn.style.display = "none";
        } else if (now >= start && now <= end) {
            status.innerHTML = "Open";
            btn.style.display = "block";
        } else {
            status.innerHTML = "Closed";
            btn.style.display = "none";
        }
    });
}

updateQuizStatus();
setInterval(updateQuizStatus, 30000);
</script>

</body>
</html>