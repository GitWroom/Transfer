<?php
// Assuming you have a user object available
$user_avatar = get_user_avatar(); // Replace with actual function call to get user avatar
$user_full_name = get_user_full_name(); // Replace with actual function call to get user full name
$user_role = get_user_role(); // Replace with actual function call to get user role

// Update header layout to display user information
?>
<div class="header-user-info">
    <img src="<?php echo $user_avatar; ?>" alt="User Avatar" class="user-avatar" />
    <span class="user-full-name"><?php echo $user_full_name; ?></span>
    <span class="user-role"><?php echo $user_role; ?></span>
</div>