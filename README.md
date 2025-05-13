# PowerGrid Installation Instructions

## Issue: Class "PowerComponents\LivewirePowerGrid\PowerGridComponent" not found

This error occurs because the PowerGrid package is listed in composer.json but has not been properly installed. The package is not present in the vendor directory, which is why the class is not found.

## Solution

### Temporary Solution
A temporary solution has been implemented by:
1. Modifying the SymbolTable component to use standard Livewire functionality instead of PowerGrid
2. Creating a simple table view with search, sorting, and pagination

### Permanent Solution
To properly install PowerGrid and use its full functionality, follow these steps:

1. Run the included batch file:
   ```
   .\install-powergrid.bat
   ```
   
   This will run `composer update` to install the PowerGrid package.

2. Alternatively, you can run the following command manually:
   ```
   composer update
   ```

3. After installation, you may need to publish the PowerGrid assets:
   ```
   php artisan vendor:publish --tag=livewire-powergrid-config
   php artisan vendor:publish --tag=livewire-powergrid-views
   ```

4. Once PowerGrid is properly installed, you can revert the SymbolTable component to use PowerGrid functionality by:
   - Restoring the original PowerGridComponent extension
   - Restoring the WithExport trait
   - Restoring the PowerGrid-specific methods

## Additional Resources
- [PowerGrid Documentation](https://livewire-powergrid.com/)
- [PowerGrid GitHub Repository](https://github.com/Power-Components/livewire-powergrid)
