let selectedDate = null;
let selectedTime = null;

document.querySelectorAll('.slot-free').forEach(tile => {
    tile.addEventListener('click', () => {
        document.querySelectorAll('.slot-free').forEach(t => t.classList.remove('active-free'));
        tile.classList.add('active-free');
        
        // Get the time from first column of the row
        const row = tile.closest('tr');
        const timeCell = row.querySelector('th:first-child');
        const time = timeCell.textContent.trim();
        
        // Find which cell in tbody (column number)
        const allTd = row.querySelectorAll('td');
        let columnIndex = -1;
        for (let i = 0; i < allTd.length; i++) {
            if (allTd[i] === tile) {
                columnIndex = i;
                break;
            }
        }
        
        if (columnIndex === -1) {
            console.error('Could not find column index');
            return;
        }
        
        // Get the date from thead last row, accounting for corner cell
        // thead has 8 th elements: corner-cell + 7 days
        const dateHeaderRow = document.querySelector('thead tr:last-child');
        const dateHeaders = dateHeaderRow.querySelectorAll('th');
        // columnIndex 0 = 1st day (dateHeaders[1]), columnIndex 1 = 2nd day (dateHeaders[2]), etc.
        const dayNumber = dateHeaders[columnIndex + 1].textContent.trim();
        
        // Get month and year from header
        const monthHeader = document.querySelector('.grafik-miesiac').textContent;
        const [month, year] = monthHeader.split(' ');
        
        // Build date in DD-MM format
        selectedDate = `${dayNumber}-${getMonthNumber(month)}`;
        selectedTime = time;
        
        // Update footer display
        updateFooter();
    });
});

document.querySelector('.btn-rezerwacja').addEventListener('click', () => {
    if (!selectedDate || !selectedTime) {
        alert('Proszę wybrać dzień i godzinę');
        return;
    }
    
    // Submit via fetch
    const formData = new FormData();
    formData.append('data', selectedDate);
    formData.append('godzina', selectedTime);
    
    fetch('rezerwacja-grupowe.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (response.ok) {
            window.location.href = 'sukces.php?type=rezerwacja_grupowa';
        } else {
            alert('Błąd rezerwacji: ' + response.status);
        }
    })
    .catch(error => {
        alert('Błąd: ' + error.message);
    });
});

function updateFooter() {
    const dateDisplay = document.getElementById('date-display');
    const timeDisplay = document.getElementById('time-display');
    
    if (selectedDate) {
        dateDisplay.textContent = `Rezerwacja Grupowa Dnia ${selectedDate}`;
    }
    if (selectedTime) {
        timeDisplay.textContent = `Wybrana godzina: ${selectedTime}`;
    }
}

function getMonthNumber(monthName) {
    const months = {
        'Styczeń': '01', 'Luty': '02', 'Marzec': '03',
        'Kwiecień': '04', 'Maj': '05', 'Czerwiec': '06',
        'Lipiec': '07', 'Sierpień': '08', 'Wrzesień': '09',
        'Październik': '10', 'Listopad': '11', 'Grudzień': '12'
    };
    return months[monthName] || '00';
}