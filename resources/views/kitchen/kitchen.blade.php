<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kitchen UI</title>
    <style>
        body{
            background: #554023;  /* fallback for old browsers */
            background: -webkit-linear-gradient(to right, #ee7642, #554023);  /* Chrome 10-25, Safari 5.1-6 */
            background: linear-gradient(to right, #a04834, #3a2c18); /* W3C, IE 10+/ Edge, Firefox 16+, Chrome 26+, Opera 12+, Safari 7+ */

        }

        select, ::picker(select) {
            appearance: base-select;
        }

        ::picker(select){
            background: #ee7642;
            border: none;
            color: black;
            padding: 5px;
            border-radius: 4px;
        }

        select option:hover{
            color: white;
            background:rgba(20,20,20,0.5);
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <!-- title -->
    <h1 class="text-white text-3xl text-center font-bold my-10">KITCHEN ROOM</h1>

    <!-- small nav bar -->
     <nav class="grid grid-cols-1 sm:grid-cols-2 m-auto gap-3">
        <div class="flex items-center bg-[rgba(20,20,20,0.5)] backdrop-blur-3xl mt-5 px-4 py-2 rounded-4xl m-auto w-70 md:w-80 lg:w-100 border border-amber-600 sm:mr-0">
            <h3 class="text-[#ee7642] text-2xl font-extrabold font-sans cursor-pointer" onclick="document.location='#'">RestoMenu</h3>

            <svg class="w-10 h-9 text-[#ee7642]  cursor-pointer ml-5 hover:bg-[#222] active:bg-[#111] rounded-4xl p-0.5 ml-auto" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24" onclick="document.location='#'">
                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5.365V3m0 2.365a5.338 5.338 0 0 1 5.133 5.368v1.8c0 2.386 1.867 2.982 1.867 4.175 0 .593 0 1.292-.538 1.292H5.538C5 18 5 17.301 5 16.708c0-1.193 1.867-1.789 1.867-4.175v-1.8A5.338 5.338 0 0 1 12 5.365ZM8.733 18c.094.852.306 1.54.944 2.112a3.48 3.48 0 0 0 4.646 0c.638-.572 1.236-1.26 1.33-2.112h-6.92Z"/>
            </svg>

            <button onclick="toggleFullScreen()" class="hover:bg-[#222] active:bg-[#111] rounded-4xl p-0.5">
                <svg xmlns="http://w3.org" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-8 text-[#ee7642]">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3.75v4.5m0-4.5h4.5m-4.5 0L9 9M3.75 20.25v-4.5m0 4.5h4.5m-4.5 0L9 15M20.25 3.75h-4.5m4.5 0v4.5m0-4.5L15 9m5.25 11.25h-4.5m4.5 0v-4.5m0 4.5L15 15" />
                </svg>
            </button>

        </div>

        
        <select class="bg-[rgba(20,20,20,0.5)] backdrop-blur-3xl mt-5 px-3 py-3.5 rounded-4xl m-auto border border-amber-600 text-[#ee7642] font-semibold w-70 sm:w-none sm:ml-0">
            <option value="#">Home Delivery</option>
            <option value="#">Counter Pickup</option>
        </select>
        
     </nav>

    <!-- javascript for full screen mode inside small nav bar -->
     <script>
        function toggleFullScreen() {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen().catch((err) => {
                    alert(`Error attempting to enable full-screen mode: ${err.message} (${err.name})`);
                });
            } else {
                if (document.exitFullscreen) {
                    document.exitFullscreen();
                }
            }
        }
     </script>

    
    <section class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-3">
        <!-- order 1 -->
        <div class="flex flex-col text-black bg-[rgba(20,20,20,0.5)] backdrop-blur-2xl w-70 md:w-55 lg:w-50 h-full m-auto my-10 rounded-2xl p-0 border border-amber-600 hover:shadow-[0px_3px_20px_#ee7642] transition duration-500 active:shadow-none">
            <div class="bg-amber-700 rounded-t-2xl px-3 py-2 flex items-center">
                <h2 class="text-white font-sans font-bold">Table 1</h2>
                <span class="text-white ml-auto border border-white py-0.5 px-2 rounded-2xl">5 Minutes</span>
            </div>

            <div class="text-white px-5 py-5">
                <p>1. Classic Burger</p>
                <p>2. Fried Spicy Chicken</p>
                <p>3. Fried Potato</p>
            </div>

            <div class="bg-amber-700 mt-auto py-2 rounded-b-2xl text-center text-white">
                Home Delivery
            </div>
        </div>

        <!-- order 2 -->

        <div class="flex flex-col text-black bg-[rgba(20,20,20,0.5)] backdrop-blur-2xl w-70 md:w-55 lg:w-50 h-full m-auto my-10 justify-center rounded-2xl p-0 border border-amber-600 hover:shadow-[0px_3px_20px_#ee7642] transition duration-500 active:shadow-none">
            <div class="bg-amber-700 rounded-t-2xl px-3 py-2 flex items-center">
                <h2 class="text-white font-sans font-bold">Table 2</h2>
                <span class="text-white ml-auto border border-white py-0.5 px-2 rounded-2xl">10 Minutes</span>
            </div>

            <div class="text-white px-5 py-5">
                <p>1. Classic Burger</p>
                <p>2. Caesar Salad</p>
                <p>3. Fried Rice</p>
            </div>

            <div class="bg-amber-700 mt-auto py-2 rounded-b-2xl text-center text-white">
                Home Delivery
            </div>
        </div>

        <!-- order 3 -->

        <div class="flex flex-col text-black bg-[rgba(20,20,20,0.5)] backdrop-blur-2xl w-70 md:w-55 lg:w-50 h-full m-auto my-10 justify-center rounded-2xl p-0 border border-amber-600 hover:shadow-[0px_3px_20px_#ee7642] transition duration-500 active:shadow-none">
            <div class="bg-amber-700 rounded-t-2xl px-3 py-2 flex items-center">
                <h2 class="text-white font-sans font-bold">Table 3</h2>
                <span class="text-white ml-auto border border-white py-0.5 px-2 rounded-2xl">11 Minutes</span>
            </div>

            <div class="text-white px-5 py-5">
                <p>1. Black Burger</p>
                <p>2. Spicy Hotdog</p>
                <p>3. Fried Potato</p>
            </div>

            <div class="bg-amber-700 mt-auto py-2 rounded-b-2xl text-center text-white">
                Counter Pickup
            </div>
        </div>


        <!-- order 4 -->

        <div class="flex flex-col text-black bg-[rgba(20,20,20,0.5)] backdrop-blur-2xl w-70 md:w-55 lg:w-50 h-full m-auto my-10 justify-center rounded-2xl p-0 border border-amber-600 hover:shadow-[0px_3px_20px_#ee7642] transition duration-500 active:shadow-none">
            <div class="bg-amber-700 rounded-t-2xl px-3 py-2 flex items-center">
                <h2 class="text-white font-sans font-bold">Table 4</h2>
                <span class="text-white ml-auto border border-white py-0.5 px-2 rounded-2xl">12 Minutes</span>
            </div>

            <div class="text-white px-5 py-5">
                <p>1. Coke</p>
                <p>2. Spicy Noodle</p>
                <p>3. Spicy Chicken</p>
            </div>

            <div class="bg-amber-700 mt-auto py-2 rounded-b-2xl text-center text-white">
                Counter Pickup
            </div>
        </div>


        <!-- order 5 -->

        <div class="flex flex-col text-black bg-[rgba(20,20,20,0.5)] backdrop-blur-2xl w-70 md:w-55 lg:w-50 h-full m-auto my-10 justify-center rounded-2xl p-0 border border-amber-600 hover:shadow-[0px_3px_20px_#ee7642] transition duration-500 active:shadow-none">
            <div class="bg-amber-700 rounded-t-2xl px-3 py-2 flex items-center">
                <h2 class="text-white font-sans font-bold">Table 5</h2>
                <span class="text-white ml-auto border border-white py-0.5 px-2 rounded-2xl">12 Minutes</span>
            </div>

            <div class="text-white px-5 py-5">
                <p>1. Sprite</p>
                <p>2. Spicy Noodle</p>
                <p>3. Spicy Chicken</p>
            </div>

            <div class="bg-amber-700 mt-auto py-2 rounded-b-2xl text-center text-white">
                Home Delivery
            </div>
        </div>

        <!-- order 6 -->

        <div class="flex flex-col text-black bg-[rgba(20,20,20,0.5)] backdrop-blur-2xl w-70 md:w-55 lg:w-50 h-full m-auto my-10 justify-center rounded-2xl p-0 border border-amber-600 hover:shadow-[0px_3px_20px_#ee7642] transition duration-500 active:shadow-none">
            <div class="bg-amber-700 rounded-t-2xl px-3 py-2 flex items-center">
                <h2 class="text-white font-sans font-bold">Table 6</h2>
                <span class="text-white ml-auto border border-white py-0.5 px-2 rounded-2xl">14 Minutes</span>
            </div>

            <div class="text-white px-5 py-5">
                <p>1. Classic Burger</p>
                <p>2. Spicy Potato</p>
                <p>3. Spicy Chicken</p>
            </div>

            <div class="bg-amber-700 mt-auto py-2 rounded-b-2xl text-center text-white">
                Counter Pickup
            </div>
        </div>

    </section>
    
</body>
</html>