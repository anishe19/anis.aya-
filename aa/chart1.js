document.addEventListener('DOMContentLoaded', function() {
  const ctx = document.getElementById('myChart');
  if (ctx) {
    new Chart(ctx, {
      type: 'bar',
      data: {
        labels: ['1MS', '2MS', '3MS', '4MS'],
        datasets: [{
          label: ' % Percentage ',
          data: [67, 87, 30, 70],
          backgroundColor: '#6495ED',
          borderColor: '#6495ED', 
          borderWidth: 1
        }]
      },
      options: {
        scales: {
          y: {
            beginAtZero: true
          }
        }
      }
    });
  }
});
