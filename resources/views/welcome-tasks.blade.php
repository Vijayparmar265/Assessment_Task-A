<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assessment Tasks - Dashboard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .container { 
            max-width: 1000px; 
            width: 100%;
        }
        h1 { 
            color: white; 
            text-align: center; 
            margin-bottom: 50px; 
            font-size: 3em;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.2);
        }
        .tasks-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); 
            gap: 30px; 
        }
        .task-card { 
            background: white; 
            border-radius: 12px; 
            padding: 40px; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            transition: transform 0.3s, box-shadow 0.3s;
        }
        .task-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.3);
        }
        .task-card h2 { 
            color: #2c3e50; 
            margin-bottom: 15px; 
            font-size: 2em;
        }
        .task-card p { 
            color: #7f8c8d; 
            margin-bottom: 25px; 
            line-height: 1.6;
        }
        .task-card ul {
            list-style: none;
            margin-bottom: 25px;
        }
        .task-card li {
            color: #34495e;
            padding: 8px 0;
            padding-left: 25px;
            position: relative;
        }
        .task-card li:before {
            content: "✓";
            position: absolute;
            left: 0;
            color: #27ae60;
            font-weight: bold;
        }
        .btn { 
            display: inline-block;
            padding: 15px 30px; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white; 
            text-decoration: none; 
            border-radius: 8px; 
            font-weight: 600;
            transition: all 0.3s;
            text-align: center;
        }
        .btn:hover { 
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        .badge {
            display: inline-block;
            padding: 5px 12px;
            background: #27ae60;
            color: white;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: bold;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🚀 Assessment Tasks Dashboard</h1>
        
        <div class="tasks-grid">
            <div class="task-card">
                <span class="badge">✅ COMPLETE</span>
                <h2>Task A</h2>
                <p>Product Import System with CSV validation, chunked uploads, and image processing</p>
                <ul>
                    <li>CSV Import with validation</li>
                    <li>Chunked file uploads</li>
                    <li>Image processing & optimization</li>
                    <li>Queue-based processing</li>
                    <li>Unit tests included</li>
                </ul>
                <a href="{{ route('task-dashboard') }}" class="btn">View Task A Dashboard</a>
            </div>

            <div class="task-card">
                <span class="badge">✅ COMPLETE</span>
                <h2>Task B</h2>
                <p>Laravel Package: User Discounts with deterministic stacking and full test suite</p>
                <ul>
                    <li>PSR-4 Composer package</li>
                    <li>Discount assignment & application</li>
                    <li>Usage caps & concurrency safety</li>
                    <li>Complete audit trail</li>
                    <li>18 tests passing (100%)</li>
                </ul>
                <a href="{{ route('discount.demo') }}" class="btn">View Task B Demo</a>
            </div>
        </div>
    </div>
</body>
</html>
