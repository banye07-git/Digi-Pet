//board
let board;
let boardWidth = 900;
let boardHeight = 400;
let context;

//Dino
let dinoWidth = 85;
let dinoHeight = 94;
let dinoX = 50;
let dinoY = boardHeight - dinoHeight;
let dinoImg;

//Cactus
let cactusArray = [];

let cactus1width = 30;
let cactus2width = 65;
let cactus3width = 90;

let cactusHeight = 65;
let cactusX = 700;  
let cactusY = boardHeight - cactusHeight;

let cactus1Img;
let cactus2Img;
let cactus3Img;

//game physics
let velocityX = -6; //cactus moving speed   
let velocityY = 0; //dino jump speed
let gravity = 0.4; //dino falling speed

let gameOver = false;
let score = 0;
let gameOverImg;
let resetImg;

let dino = {
    x: dinoX,
    y: dinoY,
    width: dinoWidth,
    height: dinoHeight,
}

window.onload = function(){
    board = document.getElementById("board");
    board.height = boardHeight;
    board.width = boardWidth;
    context = board.getContext("2d"); //used for drawing on the board


    //context.fillStyle = "rgb(0, 255, 0)"; //color of dino
    //context.fillRect(dino.x, dino.y, dino.width, dino.height); //draw dino on board


    dinoImg = new Image();
    dinoImg.src = "./img/dino.png"; // load dino image
    dinoImg.onload = function(){
        if (dinoImg.complete && dinoImg.naturalWidth > 0) {
            context.drawImage(dinoImg, dino.x, dino.y, dino.width, dino.height); //draw dino on board
        }
    }

    cactus1Img = new Image();
    cactus1Img.src = "./img/cactus1.png"; // load cactus image

    cactus2Img = new Image();
    cactus2Img.src = "./img/cactus2.png";

    cactus3Img = new Image();
    cactus3Img.src = "./img/cactus3.png";

    gameOverImg = new Image();
    // Draw the overlay when loaded if the collision happens before it finishes loading.
    gameOverImg.onload = drawGameOver;
    gameOverImg.src = "./img/game-over.png";

    resetImg = new Image();
    resetImg.onload = drawGameOver;
    resetImg.src = "./img/reset.png";

    requestAnimationFrame(update); //call update function before next repaint
    setInterval(generateCactus, 1000); //generate cactus every 1 second
    document.addEventListener("keydown", jump); //call jump function when key pressed
    board.addEventListener("click", handleResetClick);
    board.addEventListener("mousemove", updateResetCursor);
    board.addEventListener("mouseleave", function(){
        board.style.cursor = "default";
    });
}

function update(){
    requestAnimationFrame(update);
    if (gameOver) return;
    context.clearRect(0, 0, board.width, board.height); //clear board before every repaint

    //dino
    velocityY += gravity; //add gravity to jump speed
    dino.y = Math.min(dino.y + velocityY, dinoY); //dino falling down, but not below ground
    if (dinoImg.complete && dinoImg.naturalWidth > 0) {
        context.drawImage(dinoImg, dino.x, dino.y, dino.width, dino.height); //draw dino on board
    }

    //cactus
    for (let i = 0; i < cactusArray.length; i++){
        let cactus = cactusArray[i];
        cactus.x += velocityX; //move cactus to left
        if (cactus.img.complete && cactus.img.naturalWidth > 0) {
            context.drawImage(cactus.img, cactus.x, cactus.y, cactus.width, cactus.height); //draw cactus on board

            if (detectCollision(dino, cactus)){
                gameOver = true;
                dinoImg.src = "./img/dino-dead.png"; //change dino image to dead dino
                dinoImg.onload = function(){
                    context.drawImage(dinoImg, dino.x, dino.y, dino.width, dino.height); //draw dead dino on board
                }
            }
        }
    }

    //score
    context.fillStyle = "black";
    context.font = "20px courier";
    score++;
    context.fillText("Score: " + score, 5, 20);
    // Draw after the final score increment so the overlay shows the final value.
    if (gameOver) drawGameOver();
}

function drawGameOver(){
    if (!gameOver || !gameOverImg.complete || gameOverImg.naturalWidth === 0) return;

    // Center the image and position the final score directly beneath it.
    let x = (board.width - gameOverImg.width) / 2;
    let y = (board.height - gameOverImg.height) / 4;
    context.drawImage(gameOverImg, x, y);

    context.save();
    context.fillStyle = "black";
    context.font = "20px courier";
    context.textAlign = "center";
    context.textBaseline = "top";
    context.fillText("Score: " + score, board.width / 2, y + gameOverImg.height + 12);
    context.restore();

    if (resetImg.complete && resetImg.naturalWidth > 0) {
        let resetButton = getResetButtonBounds();
        context.drawImage(resetImg, resetButton.x, resetButton.y);
    }
}

function getResetButtonBounds(){
    let gameOverY = (board.height - gameOverImg.height) / 4;
    let scoreY = gameOverY + gameOverImg.height + 12;

    return {
        x: (board.width - resetImg.width) / 2,
        y: scoreY + 30,
        width: resetImg.width,
        height: resetImg.height
    };
}

function isOverResetButton(event){
    if (!gameOver || !resetImg.complete || resetImg.naturalWidth === 0) return false;

    let rect = board.getBoundingClientRect();
    let canvasX = (event.clientX - rect.left) * board.width / rect.width;
    let canvasY = (event.clientY - rect.top) * board.height / rect.height;
    let button = getResetButtonBounds();

    return canvasX >= button.x && canvasX <= button.x + button.width &&
           canvasY >= button.y && canvasY <= button.y + button.height;
}

function handleResetClick(event){
    if (!isOverResetButton(event)) return;

    gameOver = false;
    score = 0;
    velocityY = 0;
    dino.y = dinoY;
    cactusArray = [];
    dinoImg.src = "./img/dino.png";
}

function updateResetCursor(event){
    board.style.cursor = isOverResetButton(event) ? "pointer" : "default";
}

function jump(e){
    if (gameOver) return;

    if ((e.code == "Space" || e.code == "ArrowUp") && dino.y == dinoY){ //if spacebar or arrow up is pressed and dino is on the ground
        velocityY = -10; //set jump speed
    }
}

function generateCactus(){
    if (gameOver) return;
    //place cactus
    let cactus = {
        img: null,
        x: cactusX,
        y: cactusY,
        width: null,
        height: cactusHeight
    }

    let generateCactusChance = Math.random();  //generate random number between 0 and 0.99999.....

    if (generateCactusChance < 0.10){ //10% chance of generating cactus3
        cactus.img = cactus3Img;
        cactus.width = cactus3width;
        
    }
    else if (generateCactusChance < 0.40){ //30% chance of generating cactus2
        cactus.img = cactus2Img;
        cactus.width = cactus2width;
        
    }
    else if (generateCactusChance < 0.90){ //50% chance of generating cactus1
        cactus.img = cactus1Img;
        cactus.width = cactus1width;
        
    } else {
        return;
    }

    cactusArray.push(cactus);

    if (cactusArray.length > 5) {
        cactusArray.shift(); //remove first element of array if more than 5 cacti on board
    }
}

function detectCollision(d, c){
    return d.x < c.x + c.width && //dino top left edge doesnt reach cactus top right edge
           d.x + d.width > c.x && //dino top right edge passes cactus top left edge
           d.y < c.y + c.height && //dino top left edge is above cactus bottom edge
           d.y + d.height > c.y; //dino bottom leftedge is passes cactus top left edge
}
           