// Logout functions
function showLogoutPopup() {
    document.getElementById('logout-popup').style.display = 'flex';
}

function hideLogoutPopup() {
    document.getElementById('logout-popup').style.display = 'none';
}

function confirmLogout() {
    // Redirection vers la page de déconnexion
    window.location.href = 'ex.html';
}

// Profile functions
async function loadProfileData() {
    try {
        const response = await fetch('get_teacher_profile.php');
        const data = await response.json();
        
        if (data.success) {
            const teacher = data.data;
            document.getElementById('profile-photo').src = teacher.photo;
            document.getElementById('first-name').value = teacher.first_name;
            document.getElementById('last-name').value = teacher.last_name;
            document.getElementById('email').value = teacher.email;
            document.getElementById('phone').value = teacher.phone;
            document.getElementById('module').value = teacher.module;
            document.getElementById('birth-date').value = teacher.birth_date;
        } else {
            console.error('Error loading profile:', data.error);
        }
    } catch (error) {
        console.error('Error fetching profile data:', error);
    }
}

function showProfilePopup() {
    document.getElementById('profile-popup').style.display = 'flex';
    loadProfileData();
}

function hideProfilePopup() {
    document.getElementById('profile-popup').style.display = 'none';
}

// teacher name loading function
async function loadteacherName() {
    try {
        const response = await fetch('get_teacher_name.php');
        const data = await response.json();
        
        if (data.success) {
            document.getElementById('teacher-name').textContent = data.name;
        } else {
            console.error('Error loading teacher name:', data.error);
            document.getElementById('teacher-name').textContent = 'teacher';
        }
    } catch (error) {
        console.error('Error fetching teacher name:', error);
        document.getElementById('teacher-name').textContent = 'teacher';
    }
}

// Load teacher name when the page loads
document.addEventListener('DOMContentLoaded', loadteacherName); 