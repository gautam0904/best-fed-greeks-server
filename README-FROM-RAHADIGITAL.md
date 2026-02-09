This application is built off of October CMS (v1)

The public website files are located in themes/bestfedgreeks_v3.
The backend code is in plugins/raha/bfgmm and plugins/raha/bestfedgreeksusers
The app backend code is in plugins/raha/bestfedgreeksusers/http

We utilize plugins/raha/jwtauth/ for the app authentication and routing to the http folder.
Some modifications were done to the jwtauth to support both student (users) and chefs (backend users) to login to the app.

This information should help you get started on the directory structure. Please view the README.md that octobercms to know how their app folders are structured