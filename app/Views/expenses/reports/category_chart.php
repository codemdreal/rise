<div class="card-body ">
    <canvas id="expense-category-chart" style="width:100%; height: 350px;"></canvas>
</div>

<script type="text/javascript">
    initExpenseCategoryChart = function (labels, data) {
        var colorPlate = AppChart.palette();

        var color = data.length <= 50 ? colorPlate.slice(0, data.length) : generateColors(data.length);

        var expenseCategoryChart = document.getElementById("expense-category-chart");

        new Chart(expenseCategoryChart, {
            type: 'pie',
            data: {
                labels: labels,
                datasets: [
                    {
                        data: data,
                        backgroundColor: color,
                        borderWidth: 0
                    }]
            },
            options: {
                cutoutPercentage: 60,
                responsive: true,
                maintainAspectRatio: false,
                tooltips: {
                    callbacks: {
                        label: function (tooltipItems, data) {
                            if (tooltipItems) {
                                return " " + data.labels[tooltipItems.index];
                            } else {
                                return false;
                            }
                        },
                        afterLabel: function (tooltipItem, data) {
                            var dataset = data['datasets'][0];
                            var percent = Math.round((dataset['data'][tooltipItem['index']] / dataset["_meta"][Object.keys(dataset["_meta"])[0]]['total']) * 100);
                            return " " + toCurrency(dataset['data'][tooltipItem['index']]) + ' (' + percent + '%)';
                        }
                    }
                },
                legend: {
                    display: true,
                    position: 'bottom',
                },
                animation: {
                    animateScale: true
                }
            }
        });
    };

    // generate random color
    function generateColors(count) {
        var colors = [];

        for (var i = 0; i < count; i++) {
            var color = '#' + Math.floor(Math.random() * 12345678).toString(16);
            colors.push(color);
        }
        return colors;
    }

    $(document).ready(function () {
        initExpenseCategoryChart(<?php echo json_encode($label) ?>, <?php echo json_encode($data) ?>);
    });
</script>