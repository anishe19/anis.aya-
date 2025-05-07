

document.addEventListener("DOMContentLoaded", function () {
    const canvas = document.getElementById('scheduleChart');
    canvas.width = 500; 
    canvas.height = 400; 
    const ctx2 = canvas.getContext('2d');

    new Chart(ctx2, {
        type: 'doughnut',
  data: {
    labels: ['Math', 'Science', 'History', 'Physics', 'Free Time'],
    datasets: [{
      label: 'Weekly Hours',
      data: [6, 4, 3, 5, 10],
      backgroundColor: ['#3f51b5', '#009688', '#ff5722', '#ffc107', '#9e9e9e'],
      hoverOffset: 10
    }]
  },
        options: {
            responsive: false, 
            cutout: '60%', 
            layout: {
                padding: 30
            },
            plugins: {
                legend: {
                    position: 'top'
                }
            }
        }
    });
});
document.addEventListener("DOMContentLoaded", function () {
    const menuToggle = document.querySelector(".menu-toggle");
    const navMenu = document.querySelector(".top-bar nav");

    menuToggle.addEventListener("click", function () {
        navMenu.style.display = (navMenu.style.display === "flex") ? "none" : "flex";
    });
});