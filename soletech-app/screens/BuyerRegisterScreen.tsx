"use client"

import { useState } from "react"
import {
  View, Text, TextInput, TouchableOpacity, ScrollView,
  StyleSheet, Alert, ActivityIndicator, Image
} from "react-native"
import { Ionicons } from "@expo/vector-icons"
import * as ImagePicker from "expo-image-picker"

const BuyerRegisterScreen = ({ navigation }: { navigation: any }) => {
  const [email, setEmail] = useState("")
  const [firstname, setFirstname] = useState("")
  const [lastname, setLastname] = useState("")
  const [middle, setMiddle] = useState("")
  const [contact, setContact] = useState("")
  const [address, setAddress] = useState("")
  const [username, setUsername] = useState("")
  const [password, setPassword] = useState("")
  const [confirmPassword, setConfirmPassword] = useState("")
  const [image, setImage] = useState<string | null>(null)
  const [loading, setLoading] = useState(false)

  // 📷 Function to pick from gallery or camera
  const handleImageSelect = async () => {
    Alert.alert(
      "Select Image",
      "Choose an option",
      [
        { text: "Camera", onPress: openCamera },
        { text: "Gallery", onPress: openGallery },
        { text: "Cancel", style: "cancel" },
      ]
    )
  }

  const openCamera = async () => {
    const permission = await ImagePicker.requestCameraPermissionsAsync()
    if (!permission.granted) {
      Alert.alert("Permission denied", "Camera access is required to take photos.")
      return
    }

    const result = await ImagePicker.launchCameraAsync({
      allowsEditing: true,
      aspect: [1, 1],
      quality: 0.8,
    })

    if (!result.canceled) setImage(result.assets[0].uri)
  }

  const openGallery = async () => {
    const permission = await ImagePicker.requestMediaLibraryPermissionsAsync()
    if (!permission.granted) {
      Alert.alert("Permission denied", "Gallery access is required to select a photo.")
      return
    }

    const result = await ImagePicker.launchImageLibraryAsync({
      mediaTypes: ImagePicker.MediaTypeOptions.Images,
      allowsEditing: true,
      aspect: [1, 1],
      quality: 0.8,
    })

    if (!result.canceled) setImage(result.assets[0].uri)
  }

  const handleRegister = async () => {
    if (!email || !username || !password || !confirmPassword) {
      Alert.alert("Error", "Please fill in all fields")
      return
    }

    if (password !== confirmPassword) {
      Alert.alert("Error", "Passwords do not match")
      return
    }

    setLoading(true)
    try {
      const formData = new FormData()
      formData.append("email", email)
      formData.append("username", username)
      formData.append("password", password)
      formData.append("firstname", firstname)
      formData.append("lastname", lastname)
      formData.append("middle", middle)
      formData.append("contact", contact)
      formData.append("address", address)

      if (image) {
        formData.append("profile_image", {
          uri: image,
          name: "profile.jpg",
          type: "image/jpeg",
        } as any)
      }

      const response = await fetch("http://192.168.1.10:8000/API/buyer_register.php", {
        method: "POST",
        body: formData,
        headers: { "Content-Type": "multipart/form-data" },
      })

      const data = await response.json()

      if (response.ok) {
        Alert.alert("Success", "Registration successful! Please log in.")
        navigation.navigate("Login")
      } else {
        Alert.alert("Error", data.message || "Registration failed")
      }
    } catch (error) {
      Alert.alert("Error", "Failed to connect to server")
    } finally {
      setLoading(false)
    }
  }

  return (
    <ScrollView style={styles.container} contentContainerStyle={styles.contentContainer}>
      <TouchableOpacity style={styles.backButton} onPress={() => navigation.goBack()}>
        <Ionicons name="arrow-back" size={24} color="#4a2c2a" />
      </TouchableOpacity>

      <View style={styles.formContainer}>
        <Text style={styles.formTitle}>Buyer Registration</Text>

        {/* 📸 Profile Image Picker */}
        <TouchableOpacity style={styles.imagePicker} onPress={handleImageSelect} disabled={loading}>
          {image ? (
            <Image source={{ uri: image }} style={styles.profileImage} />
          ) : (
            <View style={styles.imagePlaceholder}>
              <Ionicons name="camera" size={40} color="#4a2c2a" />
              <Text style={styles.imageText}>Upload / Take Photo</Text>
            </View>
          )}
        </TouchableOpacity>

        {/* 👇 Form Inputs */}
        <Text style={styles.label}>Firstname:</Text>
        <TextInput style={styles.input} placeholder="Enter Firstname" value={firstname} onChangeText={setFirstname} />

        <Text style={styles.label}>Lastname:</Text>
        <TextInput style={styles.input} placeholder="Enter Lastname" value={lastname} onChangeText={setLastname} />

        <Text style={styles.label}>M.I:</Text>
        <TextInput style={styles.input} placeholder="Enter Middle Initial" value={middle} onChangeText={setMiddle} />

        <Text style={styles.label}>Contact No.:</Text>
        <TextInput style={styles.input} placeholder="Enter Contact No." value={contact} onChangeText={setContact} />

        <Text style={styles.label}>Address:</Text>
        <TextInput style={styles.input} placeholder="Enter Address" value={address} onChangeText={setAddress} />

        <Text style={styles.label}>Email:</Text>
        <TextInput style={styles.input} placeholder="your@email.com" keyboardType="email-address" value={email} onChangeText={setEmail} />

        <Text style={styles.label}>Username:</Text>
        <TextInput style={styles.input} placeholder="Username" value={username} onChangeText={setUsername} />

        <Text style={styles.label}>Password:</Text>
        <TextInput style={styles.input} placeholder="••••••" secureTextEntry value={password} onChangeText={setPassword} />

        <Text style={styles.label}>Confirm Password:</Text>
        <TextInput style={styles.input} placeholder="••••••" secureTextEntry value={confirmPassword} onChangeText={setConfirmPassword} />

        <TouchableOpacity style={[styles.registerButton, loading && styles.registerButtonDisabled]} onPress={handleRegister} disabled={loading}>
          {loading ? <ActivityIndicator color="white" /> : <Text style={styles.registerButtonText}>Register</Text>}
        </TouchableOpacity>

        <TouchableOpacity onPress={() => navigation.navigate("Login")}>
          <Text style={styles.loginLink}>Already have an account? Login</Text>
        </TouchableOpacity>
      </View>
    </ScrollView>
  )
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: "#c4a079" },
  contentContainer: { padding: 20 },
  backButton: { marginBottom: 20 },
  formContainer: {
    backgroundColor: "#f1c493ff",
    borderRadius: 25,
    padding: 30,
    shadowColor: "#000",
    shadowOffset: { width: 0, height: 8 },
    shadowOpacity: 0.2,
    shadowRadius: 32,
    elevation: 5,
  },
  formTitle: {
    fontSize: 28,
    fontWeight: "700",
    color: "white",
    textAlign: "center",
    marginBottom: 25,
  },
  imagePicker: { alignItems: "center", marginBottom: 25 },
  imagePlaceholder: {
    width: 120,
    height: 120,
    borderRadius: 60,
    borderWidth: 2,
    borderColor: "#4a2c2a",
    justifyContent: "center",
    alignItems: "center",
    backgroundColor: "#fff",
  },
  imageText: {
    fontSize: 12,
    color: "#4a2c2a",
    marginTop: 5,
    fontWeight: "500",
  },
  profileImage: {
    width: 120,
    height: 120,
    borderRadius: 60,
    borderWidth: 2,
    borderColor: "#4a2c2a",
  },
  label: { fontSize: 14, fontWeight: "500", color: "#4a2c2a", marginBottom: 8 },
  input: {
    backgroundColor: "#fff",
    borderRadius: 12,
    padding: 14,
    marginBottom: 20,
    fontSize: 16,
    color: "#4a2c2a",
  },
  registerButton: {
    backgroundColor: "#e19a52",
    borderRadius: 12,
    padding: 16,
    alignItems: "center",
    marginBottom: 15,
    borderWidth: 1,
    borderColor: "#4a2c2a",
  },
  registerButtonDisabled: { opacity: 0.6 },
  registerButtonText: { color: "white", fontSize: 16, fontWeight: "700" },
  loginLink: {
    color: "#4a2c2a",
    fontSize: 14,
    fontWeight: "700",
    textDecorationLine: "underline",
    textAlign: "center",
  },
})

export default BuyerRegisterScreen
