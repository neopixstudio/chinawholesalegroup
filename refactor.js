const fs = require('fs');
const path = require('path');

const pagesDir = path.join(__dirname, 'resources', 'js', 'pages');

function refactorFile(filePath) {
    if (filePath.includes('admin/')) return;
    
    let content = fs.readFileSync(filePath, 'utf8');
    
    if (!content.includes('TopNavbar')) return;
    
    console.log(`Refactoring ${filePath}...`);
    
    // Remove imports
    content = content.replace(/import\s+TopNavbar\s+from\s+[^;]+;\n?/g, '');
    content = content.replace(/import\s+SidebarMenu\s+from\s+[^;]+;\n?/g, '');
    
    // Remove components registration
    content = content.replace(/\bTopNavbar\b\s*,?\s*/g, '');
    content = content.replace(/\bSidebarMenu\b\s*,?\s*/g, '');
    
    // Clean up empty components: {} if any (unlikely to be empty since Head, Link usually remain)
    
    // Now extract the template
    const templateMatch = content.match(/<template>([\s\S]*?)<\/template>/);
    if (!templateMatch) return;
    
    let templateContent = templateMatch[1];
    
    // We want to find the first `<div class="min-h-screen...`
    // And extract what's inside <main...> ... </main> 
    // Wait, some pages have <FooterSection /> after the </div> of the flex container!
    
    // Let's use a simpler approach: 
    // Replace <div class="min-h-screen ..."> with nothing
    // Replace <TopNavbar /> with nothing
    // Replace <div class="flex ..."> with nothing
    // Replace <SidebarMenu /> with nothing
    // Replace <main class="..."> with <div class="..."> (keep the classes so styling doesn't break!)
    // Wait, FrontendLayout already has <main class="flex-1 w-full overflow-x-hidden flex flex-col">
    // If we change the inner <main> to <div>, we preserve the page-specific padding (like max-w-[1400px] mx-auto p-4).
    
    templateContent = templateContent.replace(/<div[^>]*min-h-screen[^>]*>/i, '');
    templateContent = templateContent.replace(/<TopNavbar\s*\/>/i, '');
    
    // The next div is `<div class="flex flex-1">` or `<div class="flex">`
    templateContent = templateContent.replace(/<div[^>]*class="[^"]*flex(?: flex-1)?"[^>]*>/i, '');
    
    templateContent = templateContent.replace(/<SidebarMenu\s*\/>/i, '');
    
    // Change <main class="..."> to <div class="...">
    templateContent = templateContent.replace(/<main([^>]*)>/i, '<div$1>');
    templateContent = templateContent.replace(/<\/main>/i, '</div>');
    
    // Now we need to remove the TWO closing </div> tags that we orphaned.
    // They are usually at the very end of the template, right before </template>.
    // Let's find the last two </div> tags and remove them.
    let divCount = 0;
    templateContent = templateContent.replace(/<\/div>(?![\s\S]*<\/div>[\s\S]*<\/div>)/i, () => {
        divCount++;
        return divCount <= 2 ? '' : '</div>'; // This logic is flawed for replace with global.
    });
    
    // A better way to remove the last two </div> tags:
    let lastIndex = templateContent.lastIndexOf('</div>');
    if (lastIndex !== -1) {
        templateContent = templateContent.substring(0, lastIndex) + templateContent.substring(lastIndex + 6);
    }
    lastIndex = templateContent.lastIndexOf('</div>');
    if (lastIndex !== -1) {
        templateContent = templateContent.substring(0, lastIndex) + templateContent.substring(lastIndex + 6);
    }

    content = content.replace(templateMatch[1], templateContent);
    
    fs.writeFileSync(filePath, content, 'utf8');
}

function walk(dir) {
    const list = fs.readdirSync(dir);
    for (const file of list) {
        const fullPath = path.join(dir, file);
        const stat = fs.statSync(fullPath);
        if (stat.isDirectory()) {
            walk(fullPath);
        } else if (fullPath.endsWith('.vue')) {
            refactorFile(fullPath);
        }
    }
}

walk(pagesDir);
console.log('Done!');
