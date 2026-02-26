<p class="header">Dear {{ $user->full_name }},</p>
<p>Your account has been approved. You can now log in and start using the system.</p>
<p>Best regards,<br>Admin Team</p>


<style setup>
    .header{
        display: flex;
        justify-content: center;
        font-weight: 400;
        font-size: large;
    }
</style>