/**
 * Add edit shortcuts to links with "nid" attributes.
 *
 * This is only used in the legacy PHP implementation, for admin purposes.
 */

document.addEventListener("DOMContentLoaded", function () {
  // Find all <a> tags with non-empty "nid" attribute
  const linksWithNid = document.querySelectorAll('a[nid]:not([nid=""])');

  linksWithNid.forEach((link) => {
    const editButton = document.createElement("a");
    const nid = link.getAttribute("nid");

    editButton.href = `https://dsff-cms.informatic.net/node/${nid}/edit`;
    editButton.className = "edit-shortcut";
    editButton.innerHTML = "✏️";
    editButton.title = "Edita";
    editButton.target = "_blank";

    editButton.style.position = "absolute";
    editButton.style.display = "none";
    editButton.style.background = "#fff";
    editButton.style.border = "1px solid #ccc";
    editButton.style.borderRadius = "3px";
    editButton.style.padding = "4px 8px";
    editButton.style.textDecoration = "none";
    editButton.style.boxShadow = "0 2px 4px rgba(0,0,0,0.2)";
    editButton.style.zIndex = "1000";
    editButton.style.cursor = "pointer";
    editButton.style.fontSize = "16px";

    document.body.appendChild(editButton);

    let isLinkHovered = false;
    let isButtonHovered = false;
    let hideTimeout = null;

    // Show edit button on hover
    link.addEventListener("mouseenter", function (e) {
      isLinkHovered = true;
      clearTimeout(hideTimeout);

      const rect = link.getBoundingClientRect();
      editButton.style.left = rect.right + window.scrollX - 30 + "px";
      editButton.style.top = rect.top + window.scrollY - 35 + "px";
      editButton.style.display = "block";
    });

    link.addEventListener("mouseleave", function () {
      isLinkHovered = false;

      // Delay hiding to give user time to move to the button
      hideTimeout = setTimeout(() => {
        if (!isButtonHovered && !isLinkHovered) {
          editButton.style.display = "none";
        }
      }, 300);
    });

    // Keep button visible when hovering over it
    editButton.addEventListener("mouseenter", function () {
      isButtonHovered = true;
      clearTimeout(hideTimeout);
    });

    editButton.addEventListener("mouseleave", function () {
      isButtonHovered = false;

      // Only hide if not hovering over the link
      if (!isLinkHovered) {
        hideTimeout = setTimeout(() => {
          if (!isLinkHovered && !isButtonHovered) {
            editButton.style.display = "none";
          }
        }, 200);
      }
    });

    // Add click event to prevent button from disappearing when clicked
    editButton.addEventListener("click", function (e) {
      e.stopPropagation();
    });

    // Create a larger invisible area around the path between link and button
    const createToleranceArea = () => {
      const linkRect = link.getBoundingClientRect();
      const buttonRect = editButton.getBoundingClientRect();

      // Check if mouse is in the tolerance area between link and button
      document.addEventListener("mousemove", (e) => {
        if (!isLinkHovered && !isButtonHovered) {
          // Check if mouse is in the corridor between link and button
          const inToleranceArea = isInToleranceArea(
            e.clientX,
            e.clientY,
            linkRect.right,
            linkRect.top,
            linkRect.bottom,
            buttonRect.left,
            buttonRect.top,
            buttonRect.bottom,
          );

          if (inToleranceArea) {
            clearTimeout(hideTimeout);
            editButton.style.display = "block";
          }
        }
      });
    };

    createToleranceArea();
  });

  // Helper function to check if mouse is in the tolerance area between link and button
  function isInToleranceArea(
    mouseX,
    mouseY,
    linkRight,
    linkTop,
    linkBottom,
    buttonLeft,
    buttonTop,
    buttonBottom,
  ) {
    // Vertical tolerance - check if mouse is within vertical range of either element
    const inVerticalRange =
      (mouseY >= linkTop - 10 && mouseY <= linkBottom + 10) ||
      (mouseY >= buttonTop - 10 && mouseY <= buttonBottom + 10);

    // Horizontal tolerance - check if mouse is between link and button
    const inHorizontalRange =
      mouseX >= linkRight - 5 && mouseX <= buttonLeft + 5;

    return inVerticalRange && inHorizontalRange;
  }
});
