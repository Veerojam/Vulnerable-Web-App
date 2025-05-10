let currentFiles = [];

function loadFiles() {
    fetch('get_files.php')
        .then(response => response.json())
        .then(files => {
            currentFiles = files;
            displayFiles(files);
        });
}

// Sort files
function sortFiles() {
    const sortBy = document.getElementById('sortBy').value;
    fetch(`get_files.php?sort=${sortBy}`)
        .then(response => response.json())
        .then(files => {
            currentFiles = files;
            displayFiles(files);
        });
}

// Display the files
function displayFiles(files) {
    const fileList = document.getElementById('fileList');
    fileList.innerHTML = '';
    
    files.forEach(file => {
        const fileItem = document.createElement('div');
        fileItem.className = 'file-item';
        fileItem.innerHTML = `
            <strong>${file.original_filename}</strong>
            <br>
            Type: ${file.mime_type}
            <br>
            Size: ${formatFileSize(file.file_size)}
            <br>
            Uploaded: ${new Date(file.upload_time).toLocaleString()}
            <br>
            <a href="download.php?id=${file.id}">Download</a>
            <button onclick="deleteFile(${file.id})">Delete</button>
        `;
        fileList.appendChild(fileItem);
    });
}

// Delete file
function deleteFile(fileId) {
    if (confirm('Do you really want to delete this file, like really?')) {
        fetch('delete_file.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'id=' + fileId
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                loadFiles();
            } else {
                alert('Error deleting file');
            }
        });
    }
}

// Make the file size displayed pretty
function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

// Load files when page loads
document.addEventListener('DOMContentLoaded', loadFiles); 