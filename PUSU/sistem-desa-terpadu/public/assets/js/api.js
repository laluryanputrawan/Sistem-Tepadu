/**
 * api.js - Fetch API Client Wrapper
 */

window.AppApi = {
  /**
   * Fetch Wrapper with JSON response parsing and error handling
   */
  async get(url) {
    try {
      const response = await fetch(url, {
        headers: {
          'X-Requested-With': 'XMLHttpRequest'
        }
      });
      if (!response.ok) {
        throw new Error(`HTTP error! status: ${response.status}`);
      }
      return await response.json();
    } catch (error) {
      console.error('API GET Error:', error);
      throw error;
    }
  }
};
