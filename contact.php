<?php
require_once 'config.php';

// Contact form handler
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $subject = $_POST['subject'];
    $message = $_POST['message'];

    // Email header injection
    $to = "admin@buggyapp.com";
    $headers = "From: $email\r\n";
    $headers .= "Reply-To: $email\r\n";
    $headers .= "X-Sender-Name: $name\r\n";

    // No input validation on email headers - allows injection
    mail($to, $subject, $message, $headers);

    $success = "Message sent!";
}
?>
<!DOCTYPE html>
<html>
<head><title>Contact - BuggyBlog</title></head>
<body>
    <h1>Contact Us</h1>

    <?php if ($success): ?>
        <div class="success"><?php echo $success; ?></div>
    <?php endif; ?>

    <form method="POST" action="contact.php">
        <input type="text" name="name" placeholder="Your Name" value="<?php echo $_POST['name']; ?>">
        <input type="email" name="email" placeholder="Your Email" value="<?php echo $_POST['email']; ?>">
        <input type="text" name="subject" placeholder="Subject" value="<?php echo $_POST['subject']; ?>">
        <textarea name="message" placeholder="Message"><?php echo $_POST['message']; ?></textarea>
        <button type="submit">Send</button>
    </form>
</body>
</html>
