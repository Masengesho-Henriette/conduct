document.addEventListener('DOMContentLoaded', () => {
    // Sidebar toggle
    const toggleBtn = document.querySelector('.toggle-btn');
    const sidebar = document.querySelector('.sidebar');

    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('active');
        });
    }

    // Overlay for mobile (≤ 768px) and Modal for PC (> 768px)
    const overlay = document.getElementById('mistakeOverlay');
    const modal = document.getElementById('assignMistakeModal');
    const actionDots = document.querySelectorAll('.action-dots');
    const closeOverlay = document.querySelector('.close-overlay');
    const closeModal = document.querySelector('.close-modal');
    const overlayStudentName = document.getElementById('overlayStudentName');
    const overlayStudentId = document.getElementById('overlayStudentId');
    const overlayMistakeList = document.getElementById('overlayMistakeList');
    const modalStudentName = document.getElementById('modalStudentName');
    const modalStudentId = document.getElementById('modalStudentId');
    const modalMistakeList = document.getElementById('modalMistakeList');

    function showMistakeInterface(studentId, studentName) {
        const isMobile = window.innerWidth <= 768;
        const target = isMobile ? overlay : modal;
        const studentNameEl = isMobile ? overlayStudentName : modalStudentName;
        const studentIdEl = isMobile ? overlayStudentId : modalStudentId;
        const mistakeList = isMobile ? overlayMistakeList : modalMistakeList;

        studentNameEl.textContent = `Assign Mistake - ${studentName}`;
        if (studentIdEl) studentIdEl.value = studentId;
        mistakeList.innerHTML = '<li>Loading...</li>';
        target.style.display = 'block';

        fetch(`index.php?action=get_mistakes&student_id=${encodeURIComponent(studentId)}`)
            .then(response => response.json())
            .then(data => {
                mistakeList.innerHTML = '';
                if (data.error) {
                    mistakeList.innerHTML = `<li>${data.error}</li>`;
                } else if (data.mistakes.length === 0) {
                    mistakeList.innerHTML = '<li>No mistakes assigned.</li>';
                } else {
                    data.mistakes.forEach(mistake => {
                        const li = document.createElement('li');
                        li.textContent = `${mistake.description} (-${mistake.marks_deducted} marks, ${mistake.date_assigned})`;
                        mistakeList.appendChild(li);
                    });
                }
            })
            .catch(error => {
                mistakeList.innerHTML = '<li>Error loading mistakes.</li>';
                console.error('Error:', error);
            });
    }

    actionDots.forEach(button => {
        button.addEventListener('click', (e) => {
            e.stopPropagation();
            const studentId = button.getAttribute('data-student-id-field');
            const studentName = button.getAttribute('data-student-name');
            showMistakeInterface(studentId, studentName);
        });
    });

    // Close overlay or modal
    if (closeOverlay) {
        closeOverlay.addEventListener('click', () => overlay.style.display = 'none');
    }
    if (closeModal) {
        closeModal.addEventListener('click', () => modal.style.display = 'none');
    }

    // Close overlay or modal when clicking outside
    document.addEventListener('click', (e) => {
        if (e.target === overlay) overlay.style.display = 'none';
        if (e.target === modal) modal.style.display = 'none';
    });

    // Assign mistake with confirmation prompt
    const assignForms = document.querySelectorAll('.assign-mistake-form');
    assignForms.forEach(form => {
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            const select = form.querySelector('select[name="mistake_id"]');
            const mistakeText = select.options[select.selectedIndex].text;
            const confirmAssign = confirm(`Assign "${mistakeText}" to this student?`);
            if (confirmAssign) {
                const formData = new FormData(form);
                fetch('index.php', {
                    method: 'POST',
                    body: formData
                })
                    .then(response => response.text())
                    .then(() => {
                        alert('Mistake assigned successfully.');
                        const isMobile = window.innerWidth <= 768;
                        (isMobile ? overlay : modal).style.display = 'none';
                        location.reload(); // Refresh to update marks
                    })
                    .catch(error => {
                        alert('Error assigning mistake: ' + error.message);
                        console.error('Error:', error);
                    });
            }
        });
    });

    // Edit student modal
    const editModal = document.getElementById('editModal');
    const editButtons = document.querySelectorAll('.edit-student');
    const closeModalEdit = document.querySelectorAll('.modal .close');

    if (editModal) {
        editButtons.forEach(button => {
            button.addEventListener('click', () => {
                document.getElementById('editStudentId').value = button.getAttribute('data-student-id');
                document.getElementById('editFirstName').value = button.getAttribute('data-first-name');
                document.getElementById('editSecondName').value = button.getAttribute('data-second-name');
                document.getElementById('editStudentIdField').value = button.getAttribute('data-student-id-field');
                document.getElementById('editParentName').value = button.getAttribute('data-parent-name');
                document.getElementById('editParentContact').value = button.getAttribute('data-parent-contact');
                document.getElementById('editClass').value = button.getAttribute('data-class');
                editModal.style.display = 'flex';
            });
        });

        closeModalEdit.forEach(close => {
            close.addEventListener('click', () => {
                editModal.style.display = 'none';
            });
        });

        window.addEventListener('click', (event) => {
            if (event.target === editModal) {
                editModal.style.display = 'none';
            }
        });
    }
});