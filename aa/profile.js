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
        const response = await fetch('get_student_profile.php');
        const data = await response.json();
        
        if (data.success) {
            const student = data.data;
            document.getElementById('profile-photo').src = student.photo;
            document.getElementById('first-name').value = student.first_name;
            document.getElementById('last-name').value = student.last_name;
            document.getElementById('email').value = student.email;
            document.getElementById('phone').value = student.phone;
            document.getElementById('class').value = student.class;
            document.getElementById('birth-date').value = student.birth_date;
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

// Student name loading function
async function loadStudentName() {
    try {
        const response = await fetch('get_student_name.php');
        const data = await response.json();
        
        if (data.success) {
            document.getElementById('student-name').textContent = data.name;
        } else {
            console.error('Error loading student name:', data.error);
            document.getElementById('student-name').textContent = 'Student';
        }
    } catch (error) {
        console.error('Error fetching student name:', error);
        document.getElementById('student-name').textContent = 'Student';
    }
}

// Load student name when the page loads
document.addEventListener('DOMContentLoaded', loadStudentName); 