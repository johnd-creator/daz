var controller = {};

controller['SCHNEIDER'] = {
    "options": {
        "host": "172.16.201.132",
        // "host": "192.168.100.5",
        "port": "502",
        "device": "SCHNEIDER",
    },
    "tags": {
        "dust:FloatBE": "3100",
        "flow:FloatBE": "3102",
        "humidity:FloatBE": "3104",
        "mercury:FloatBE": "3106",
        "no:FloatBE": "3108",
        "no2:FloatBE": "3110",
        "nox:FloatBE": "3112",
        "o2:FloatBE": "3114",
        "opacity:FloatBE": "3116",
        "pressure:FloatBE": "3118",
        "so2:FloatBE": "3150",
        "temperature:FloatBE": "3122",
        "co2:FloatBE": "3124",
        "co:FloatBE": "3126",
        "acxfault:Int16BE": "3128",
        "acxmaint:Int16BE": "3130",
        "acxpurge:Int16BE": "3134",
        "acxcal:Int16BE": "3132",
        "hgfault:Int16BE": "3138",
        "hgmaint:Int16BE": "3136",
        "hgcal:Int16BE": "3140",
    }
    // "tags": {
    //     "dust:FloatBE": "3000",
    //     "flow:FloatBE": "3001",
    //     "humidity:FloatBE": "3002",
    //     "mercury:FloatBE": "3003",
    //     "no:FloatBE": "3004",
    //     "no2:FloatBE": "3005",
    //     "nox:FloatBE": "3006",
    //     "o2:FloatBE": "3007",
    //     "opacity:FloatBE": "3008",
    //     "pressure:FloatBE": "3009",
    //     "so2:FloatBE": "3010",
    //     "temperature: ": "3011",
    //     "co2:FloatBE": "3012",
    //     "co:FloatBE": "3013",

    //     "acxfault:Int16BE": "3014",
    //     "acxmaint:Int16BE": "3015",
    //     "acxpurge:Int16BE": "3016",
    //     "acxcal:Int16BE": "3017",
    //     "hgfault:Int16BE": "3018",
    //     "hgmaint:Int16BE": "3019",
    //     "hgcal:Int16BE": "3020",
    // }
};
 

module.exports = controller;