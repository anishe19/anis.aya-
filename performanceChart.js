const ctx1 = document.getElementById('performanceChart').getContext('2d');

const performanceChart = new Chart(ctx1, {
  type: 'bar',
  data: {
    labels: ['1MS', '2MS', '3MS', '4MS'],
    datasets: [{
      label: 'Average Grade (%)',
      data: [85, 78, 90, 74],
      backgroundColor: ['rgb(75, 192, 192)', 'rgb(255, 205, 86)', 'rgb(153, 102, 255)', 'rgb(255, 99, 132)'],
      borderRadius: 5,
      borderWidth: 1
    }]
  },
  options: {
    responsive: true,
    scales: {
      y: {
        beginAtZero: true,
        max: 100
      }
    },
    plugins: {
      legend: {
        display: true,
        position: 'top'
      }
    }
  }
});

