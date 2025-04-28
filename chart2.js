document.addEventListener("DOMContentLoaded", function () {
    const canvas = document.getElementById('myChart2');
    canvas.width = 500; 
    canvas.height = 400; 
    const ctx = canvas.getContext('2d');

    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Parent', 'Students', 'Teachers'],
            datasets: [{
                label: 'Percentage',
                data: [30, 50, 15],
                backgroundColor: ['#FFBFC5', '#A8D1E7', '#D4A3C4'],
                borderColor: '#ffffff',
                borderWidth: 2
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

    if (menuToggle && navMenu) {
        menuToggle.addEventListener("click", function () {
            navMenu.style.display = (navMenu.style.display === "flex") ? "none" : "flex";
        });
    }
});