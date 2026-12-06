/**
 * modal.js - Modal Manager
 */

window.AppModal = {
  confirm(title, message, callback) {
    if (window.confirm(`${title}\n\n${message}`)) {
      callback();
    }
  }
};
