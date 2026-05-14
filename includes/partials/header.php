<!DOCTYPE html>
<!-- Partial header aplikasi. -->
<?php
$header_theme = isset($tema) ? $tema : (function_exists('getTheme') ? getTheme() : 'light');
$header_app_name = isset($app_name) ? $app_name : (defined('APP_NAME') ? APP_NAME : 'Perpustakaan Digital');
?>
<html lang="id" class="<?php echo $header_theme === 'dark' ? 'dark' : ''; ?>">

<head>
       
    <meta charset="UTF-8">
       
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') . ' - ' . htmlspecialchars($header_app_name, ENT_QUOTES, 'UTF-8') : htmlspecialchars($header_app_name, ENT_QUOTES, 'UTF-8'); ?></title>
       
    <meta name="description" content="Sistem Peminjaman Buku SMK Negeri">
       
    <link rel="preconnect" href="https://fonts.googleapis.com">
       
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
       
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        <script src="https://cdn.tailwindcss.com"></script>
        <script>
        // Konfigurasi Tailwind global.
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'sans-serif'],
                    },
                    colors: {
                        border: 'hsl(var(--border))',
                        input: 'hsl(var(--input))',
                        ring: 'hsl(var(--ring))',
                        background: 'hsl(var(--background))',
                        foreground: 'hsl(var(--foreground))',
                        primary: {
                            DEFAULT: 'hsl(var(--primary))',
                            foreground: 'hsl(var(--primary-foreground))',
                        },
                        secondary: {
                            DEFAULT: 'hsl(var(--secondary))',
                            foreground: 'hsl(var(--secondary-foreground))',
                        },
                        destructive: {
                            DEFAULT: 'hsl(var(--destructive))',
                            foreground: 'hsl(var(--destructive-foreground))',
                        },
                        muted: {
                            DEFAULT: 'hsl(var(--muted))',
                            foreground: 'hsl(var(--muted-foreground))',
                        },
                        accent: {
                            DEFAULT: 'hsl(var(--accent))',
                            foreground: 'hsl(var(--accent-foreground))',
                        },
                        card: {
                            DEFAULT: 'hsl(var(--card))',
                            foreground: 'hsl(var(--card-foreground))',
                        },
                        warning: {
                            DEFAULT: 'hsl(var(--warning))',
                            foreground: 'hsl(var(--warning-foreground))',
                        },
                        success: {
                            DEFAULT: 'hsl(var(--success))',
                            foreground: 'hsl(var(--success-foreground))',
                        },
                        sidebar: {
                            DEFAULT: 'hsl(var(--sidebar-background))',
                            foreground: 'hsl(var(--sidebar-foreground))',
                            primary: 'hsl(var(--sidebar-primary))',
                            'primary-foreground': 'hsl(var(--sidebar-primary-foreground))',
                            accent: 'hsl(var(--sidebar-accent))',
                            'accent-foreground': 'hsl(var(--sidebar-accent-foreground))',
                            border: 'hsl(var(--sidebar-border))',
                            muted: 'hsl(var(--sidebar-muted))',
                        },
                    },
                    borderRadius: {
                        lg: 'var(--radius)',
                        md: 'calc(var(--radius) - 2px)',
                        sm: 'calc(var(--radius) - 4px)',
                    },
                    animation: {
                        'fade-in': 'fade-in 0.4s ease-out',
                    },
                    keyframes: {
                        'fade-in': {
                            from: {
                                opacity: '0',
                                transform: 'translateY(8px)'
                            },
                            to: {
                                opacity: '1',
                                transform: 'translateY(0)'
                            },
                        },
                    },
                },
            },
        }
    </script>
        <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');

        /* Variabel warna global. */
        :root {
            --background: 210 20% 98%;
            --foreground: 215 25% 15%;
            --card: 0 0% 100%;
            --card-foreground: 215 25% 15%;
            --primary: 215 80% 48%;
            --primary-foreground: 0 0% 100%;
            --secondary: 210 30% 94%;
            --secondary-foreground: 215 25% 15%;
            --muted: 210 20% 96%;
            --muted-foreground: 215 15% 50%;
            --accent: 162 60% 42%;
            --accent-foreground: 0 0% 100%;
            --destructive: 0 72% 55%;
            --destructive-foreground: 0 0% 100%;
            --warning: 38 92% 50%;
            --warning-foreground: 0 0% 100%;
            --success: 152 60% 42%;
            --success-foreground: 0 0% 100%;
            --border: 214 20% 90%;
            --input: 214 20% 90%;
            --ring: 215 80% 48%;
            --radius: 0.75rem;
            --sidebar-background: 215 25% 15%;
            --sidebar-foreground: 210 20% 92%;
            --sidebar-primary: 215 80% 55%;
            --sidebar-primary-foreground: 0 0% 100%;
            --sidebar-accent: 215 20% 22%;
            --sidebar-accent-foreground: 210 20% 92%;
            --sidebar-border: 215 20% 25%;
            --sidebar-muted: 215 15% 50%;
        }

        .dark {
            --background: 215 25% 10%;
            --foreground: 210 20% 92%;
            --card: 215 25% 13%;
            --card-foreground: 210 20% 92%;
            --primary: 215 80% 55%;
            --primary-foreground: 0 0% 100%;
            --secondary: 215 20% 20%;
            --secondary-foreground: 210 20% 92%;
            --muted: 215 20% 18%;
            --muted-foreground: 215 15% 55%;
            --accent: 162 60% 42%;
            --accent-foreground: 0 0% 100%;
            --destructive: 0 62% 30%;
            --destructive-foreground: 0 0% 100%;
            --border: 215 20% 22%;
            --input: 215 20% 22%;
            --ring: 215 80% 55%;
            --sidebar-background: 215 28% 8%;
            --sidebar-foreground: 210 20% 92%;
            --sidebar-primary: 215 80% 55%;
            --sidebar-primary-foreground: 0 0% 100%;
            --sidebar-accent: 215 20% 15%;
            --sidebar-accent-foreground: 210 20% 92%;
            --sidebar-border: 215 20% 18%;
            --sidebar-muted: 215 15% 50%;
        }

        * {
            border-color: hsl(var(--border));
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: hsl(var(--background));
            color: hsl(var(--foreground));
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        ::-webkit-scrollbar-track {
            background: transparent;
        }

        ::-webkit-scrollbar-thumb {
            background: hsl(var(--border));
            border-radius: 999px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: hsl(var(--muted-foreground) / 0.4);
        }

        /* Glass effect */
        .glass-card {
            background-color: hsl(var(--card) / 0.8);
            backdrop-filter: blur(8px);
            border: 1px solid hsl(var(--border) / 0.5);
        }

        /* Toast animations */
        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }

            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @keyframes slideOut {
            from {
                transform: translateX(0);
                opacity: 1;
            }

            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }

        /* Line clamp */
        .line-clamp-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
    </style>
</head>

<body class="min-h-screen bg-background font-sans antialiased">