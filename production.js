const fs = require("fs");
const path = require("path");

// Get current directory name
const currentDir = path.basename(process.cwd());
const destDir = `../${currentDir}-prod`;

// Read .distignore file
let ignorePatterns = [];
const distignorePath = path.join(process.cwd(), ".distignore");
if (fs.existsSync(distignorePath)) {
	ignorePatterns = fs
		.readFileSync(distignorePath, "utf8")
		.split("\n")
		.map((line) => line.trim())
		.filter((line) => line.length > 0);
}

// Function to check if file should be ignored
function shouldIgnore(filePath) {
	return ignorePatterns.some((pattern) => filePath.includes(pattern));
}

// Create destination directory
if (!fs.existsSync(destDir)) {
	fs.mkdirSync(destDir, { recursive: true });
}

// Recursively copy files
function copyFiles(src, dest) {
	const files = fs.readdirSync(src);

	files.forEach((file) => {
		const srcPath = path.join(src, file);
		const destPath = path.join(dest, file);

		// Skip destination directory and ignored patterns
		if (file === destDir || shouldIgnore(file)) {
			return;
		}

		const stat = fs.statSync(srcPath);

		if (stat.isDirectory()) {
			if (!fs.existsSync(destPath)) {
				fs.mkdirSync(destPath, { recursive: true });
			}
			copyFiles(srcPath, destPath);
		} else {
			fs.copyFileSync(srcPath, destPath);
		}
	});
}

// Start copying
console.log("Building...");
copyFiles(process.cwd(), path.join(process.cwd(), destDir));
console.log(`\nFiles copied to ${destDir}/`);
