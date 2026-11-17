<?php

require_once
'../includes/auth.php';

require_once
'../includes/header.php';

require_once
'../includes/navbar.php';

require_once
'../includes/sidebar.php';

$user =
    $_SESSION['user']
    ?? [];
?>

<div class="content">

<h1 class="page-title">

User Profile

</h1>

<div class="form-container">

<div class="form-group">

<label>
User ID
</label>

<input
type="text"
readonly
value="<?= htmlspecialchars(
$user['user_id']
?? ''
) ?>">

</div>

<div class="form-group">

<label>
First Name
</label>

<input
type="text"
readonly
value="<?= htmlspecialchars(
$user['first_name']
?? ''
) ?>">

</div>

<div class="form-group">

<label>
Last Name
</label>

<input
type="text"
readonly
value="<?= htmlspecialchars(
$user['last_name']
?? ''
) ?>">

</div>

<div class="form-group">

<label>
Email
</label>

<input
type="text"
readonly
value="<?= htmlspecialchars(
$user['email']
?? ''
) ?>">

</div>

<div class="form-group">

<label>
Role
</label>

<input type="text" readonly value="<?= htmlspecialchars(
$user['role']
?? ''
) ?>">

</div>

<div class="form-group">

<label>Role</label>

<input type="text" readonly value="<?= htmlspecialchars(
$user['role']
?? ''
) ?>">

</div>

) ?>">

</div>

</div>

</div>

<?php

require_once
'../includes/footer.php';

?>