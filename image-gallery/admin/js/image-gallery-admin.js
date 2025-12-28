document.addEventListener('DOMContentLoaded', function() {
    // Use the selector from your previous code
    const container = document.querySelector('.igallery-container');
    const hiddenInput = document.getElementById('igallery_image_ids');

    if (!container || !hiddenInput) return;

    let draggedItem = null;

    // drag strat
    container.addEventListener('dragstart', (e) => {
        const target = e.target.closest('.igallery-item');
        if (!target) return;

        draggedItem = target;
        target.classList.add('dragging');

        e.dataTransfer.effectAllowed = 'move';
    });

    // 2. Drag End
    container.addEventListener('dragend', (e) => {
        const target = e.target.closest('.igallery-item');
        if (!target) return;

        target.classList.remove('dragging');
        draggedItem = null;

        // Update hidden input after reordering
        updateHiddenInput();
    });

    // 3. Drag Over
    container.addEventListener('dragover', (e) => {
        e.preventDefault(); // Necessary to allow dropping
        if (!draggedItem) return;

        const afterElement = getDragAfterElement(container, e.clientX, e.clientY);

        if (!afterElement) {
            container.appendChild(draggedItem);
        } else {
            container.insertBefore(draggedItem, afterElement);
        }
    });

    function getDragAfterElement(container, x, y) {
        // Get all items except the one being dragged
        const items = [...container.querySelectorAll('.igallery-item:not(.dragging)')];

        return items.reduce((closest, child) => {
            const box = child.getBoundingClientRect();

            // Calculate offset based on center of the box
            const offsetX = x - box.left - box.width / 2;
            const offsetY = y - box.top - box.height / 2;

            // For grid layouts, checking both X and Y yields better results
            if (offsetX < 0 && offsetY < 20 && offsetX > closest.offset) {
                return { offset: offsetX, element: child };
            } else {
                return closest;
            }
        }, { offset: Number.NEGATIVE_INFINITY }).element;
    }

    // 5. Update Hidden Input
    function updateHiddenInput() {
        const ids = Array.from(
            container.querySelectorAll('.igallery-item')
        ).map(item => item.dataset.id);

        hiddenInput.value = ids.join(',');
        console.log("New ID Order:", hiddenInput.value);
    }
});

// Convert array to allowed mimetypes
function getAllowedMimeTypes(exts) {
    const safeExts = Array.isArray(exts) ? exts : (exts ? [exts] : []);

    const map = {
        'jpg': 'image/jpeg',
        'jpeg': 'image/jpeg',
        'png': 'image/png',
        'gif': 'image/gif',
        'webp': 'image/webp',
    };

    return safeExts.map(ext => map[ext.toLowerCase()]).filter(Boolean);
}

document.addEventListener('DOMContentLoaded', function() {

    const button = document.getElementById('igallery_upload');
    const preview = document.querySelector('.igallery-container');
    const hiddenInp = document.getElementById('igallery_image_ids');

    if (!button || !preview || !hiddenInp || typeof wp === 'undefined' || !wp.media) {
        return;
    }

    let frame;

    button.addEventListener('click', function(e) {
        e.preventDefault();

        if (frame) {
            frame.open();
            return;
        }

        const allowedMimes = getAllowedMimeTypes(IGdata.allowed_types);
        const maxSize = getAllowedMimeTypes(IGdata.max_upload_size);

        frame = wp.media({
            title: 'Image Gallery',
            button: { text: 'Use selected images' },
            multiple: 'add',
            library: { type: allowedMimes }
        });

        frame.on('select', function() {
            const selection = frame.state().get('selection');
            let ids = [];
            let invalidFiles = [];

            const maxSizeMB = parseFloat(IGdata.max_upload_size) || 5;
            const maxSizeBytes = maxSizeMB * 1024 * 1024;

            preview.innerHTML = '';

            selection.map(function(attachment) {

                const file = attachment.toJSON();

                const fileExt = file.url.split('.').pop().toLowerCase();
                if (!IGdata.allowed_types.includes(fileExt)) {
                    invalidFiles.push(`${file.filename} (Invalid Type)`);
                    return;
                }

                if (file.filesizeInBytes > maxSizeBytes || file.size > maxSizeBytes) {
                    invalidFiles.push(`${file.filename} (Too large, max ${maxSizeMB}MB)`);
                    return;
                }

                // If valid, proceed
                ids.push(file.id);

                const wrapper = document.createElement('div');
                wrapper.className = 'igallery-item';
                wrapper.setAttribute('draggable', 'true');
                wrapper.setAttribute('data-id', file.id);

                const removeBtn = document.createElement('span');
                removeBtn.className = 'igallery-remove';
                removeBtn.title = 'Remove image';
                removeBtn.innerHTML = '&times;';

                const img = document.createElement('img');
                img.src = file.sizes?.thumbnail?.url || file.url;
                img.className = 'igalleryItem';

                wrapper.appendChild(removeBtn);
                wrapper.appendChild(img);
                preview.appendChild(wrapper);
            });

            // --- show alert if invalid files found ---
            if (invalidFiles.length > 0) {
                alert(
                    "The following files were rejected:\n\n" +
                    invalidFiles.join("\n")
                );
            }

            hiddenInp.value = ids.join(',');
        });

        frame.on('open', function() {
            const selection = frame.state().get('selection');
            const ids = hiddenInp.value ? hiddenInp.value.split(',') : [];

            ids.forEach(function(id) {
                const attachment = wp.media.attachment(id);
                attachment.fetch();
                selection.add(attachment ? [attachment] : []);
            });
        });

        frame.open();
    });

    // --- REMOVE & DRAG/DROP LOGIC ---

    // Update IDs in hidden input based on current DOM state
    function updateHiddenInput() {
        const items = preview.querySelectorAll('.igallery-item');
        const ids = Array.from(items).map(item => item.getAttribute('data-id'));
        hiddenInp.value = ids.join(',');
    }

    // Handle Removal
    preview.addEventListener('click', function(e) {
        if (e.target.classList.contains('igallery-remove')) {
            e.target.closest('.igallery-item').remove();
            updateHiddenInput();
        }
    });

    // Handle Drag and Drop
    let draggedItem = null;

    preview.addEventListener('dragstart', (e) => {
        draggedItem = e.target.closest('.igallery-item');
        if (draggedItem) draggedItem.classList.add('dragging');
    });

    preview.addEventListener('dragend', (e) => {
        if (draggedItem) {
            draggedItem.classList.remove('dragging');
            draggedItem = null;
            updateHiddenInput();
        }
    });

    preview.addEventListener('dragover', (e) => {
        e.preventDefault();
        const afterElement = getDragAfterElement(preview, e.clientX);
        if (draggedItem) {
            if (!afterElement) {
                preview.appendChild(draggedItem);
            } else {
                preview.insertBefore(draggedItem, afterElement);
            }
        }
    });

    function getDragAfterElement(container, x) {
        const draggableElements = [...container.querySelectorAll('.igallery-item:not(.dragging)')];
        return draggableElements.reduce((closest, child) => {
            const box = child.getBoundingClientRect();
            const offset = x - box.left - box.width / 2;
            if (offset < 0 && offset > closest.offset) {
                return { offset: offset, element: child };
            } else {
                return closest;
            }
        }, { offset: Number.NEGATIVE_INFINITY }).element;
    }
});